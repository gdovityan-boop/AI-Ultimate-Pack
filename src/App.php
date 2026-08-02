<?php
declare(strict_types=1);

final class App
{
    private PDO $db; private array $cfg; private array $modules;
    public function __construct(){ $this->cfg=require __DIR__.'/config.php'; $this->db=Database::connect($this->cfg['db']); $this->modules=require __DIR__.'/modules.php'; Session::start(); }
    public static function run(): void { require_once __DIR__.'/Support.php'; (new self())->handle(); }
    private function handle(): void
    {
        $path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
        if ($path==='/robots.txt') { header('Content-Type:text/plain'); echo "User-agent: *\nAllow: /\nSitemap: ".$this->url('/sitemap.xml'); return; }
        if ($path==='/sitemap.xml') { $this->sitemap(); return; }
        if (str_starts_with($path,'/admin')) { $this->admin($path); return; }
        $this->public($path);
    }
    private function admin(string $path): void
    {
        if ($path==='/admin/login') { $this->login(); return; }
        if ($path==='/admin/logout') { Session::destroy(); $this->redirect('/admin/login'); }
        Auth::require($this->db);
        if ($path==='/admin') { $this->dashboard(); return; }
        if (preg_match('~^/admin/([a-z_]+)(?:/([a-z]+))?(?:/(\d+))?$~',$path,$m)) {
            $key=$m[1]; if(!isset($this->modules[$key])) $this->notFound();
            $crud=new Crud($this->db,$key,$this->modules[$key]); $action=$m[2]??'index'; $id=(int)($m[3]??0);
            match($action){ 'create'=>$crud->form(), 'edit'=>$crud->form($id), 'delete'=>$crud->delete($id), 'export'=>$crud->exportCsv(), default=>$crud->index() };
            return;
        }
        $this->notFound();
    }
    private function login(): void
    {
        if ($_SERVER['REQUEST_METHOD']==='POST') { Security::verifyCsrf(); $u=trim($_POST['email']??''); $p=(string)($_POST['password']??''); $st=$this->db->prepare('select * from admin_users where email=? and deleted_at is null and status=1 limit 1'); $st->execute([$u]); $user=$st->fetch(); if($user && password_verify($p,$user['password_hash'])){ $_SESSION['admin_id']=$user['id']; Logger::log($this->db,'login','admin_users',(int)$user['id']); $this->redirect('/admin'); } Flash::set('error','Неверный логин или пароль'); }
        View::admin('login',['title'=>'Вход']);
    }
    private function dashboard(): void
    { $stats=[]; foreach($this->modules as $k=>$m){$stats[$m['title']]=$this->db->query("select count(*) from {$m['table']} where deleted_at is null")->fetchColumn();} View::admin('dashboard',['title'=>'Панель управления','modules'=>$this->modules,'stats'=>$stats]); }
    private function public(string $path): void
    {
        $slug=trim($path,'/') ?: 'home'; $ctx=['settings'=>$this->settings(),'modules'=>$this->modules];
        if ($slug==='services') $ctx+=['items'=>$this->rows('services'),'title'=>'Услуги'];
        elseif (preg_match('~^services/([\w-]+)$~',$slug,$m)) $ctx+=['item'=>$this->one('services',$m[1]),'title'=>'Услуга'];
        elseif ($slug==='masters') $ctx+=['items'=>$this->rows('masters'),'title'=>'Мастера'];
        elseif (preg_match('~^masters/([\w-]+)$~',$slug,$m)) $ctx+=['item'=>$this->one('masters',$m[1]),'title'=>'Мастер'];
        elseif ($slug==='blog') $ctx+=['items'=>$this->rows('blog_posts'),'title'=>'Блог'];
        elseif (preg_match('~^blog/([\w-]+)$~',$slug,$m)) $ctx+=['item'=>$this->one('blog_posts',$m[1]),'title'=>'Статья'];
        elseif ($slug==='booking' && $_SERVER['REQUEST_METHOD']==='POST') { $this->booking(); return; }
        else $ctx+=['page'=>$this->page($slug),'title'=>ucfirst($slug),'items'=>[]];
        $ctx+=['services'=>$this->rows('services',6),'masters'=>$this->rows('masters',4),'reviews'=>$this->rows('reviews',6),'gallery'=>$this->rows('gallery_items',8),'faq'=>$this->rows('faq',10),'banners'=>$this->rows('banners',3),'contacts'=>$this->rows('contacts')];
        View::site($slug==='home'?'home':'page',$ctx);
    }
    private function booking(): void { Security::verifyCsrf(); RateLimit::check('booking',5,300); $data=Validator::only($_POST,['name','phone','email','service_id','master_id','visit_date','visit_time','comment']); Validator::required($data,['name','phone','service_id','visit_date','visit_time']); $st=$this->db->prepare('insert into bookings(name,phone,email,service_id,master_id,visit_date,visit_time,comment,status,created_at) values(?,?,?,?,?,?,?,?,?,now())'); $st->execute([$data['name'],$data['phone'],$data['email'],(int)$data['service_id'],(int)$data['master_id'],$data['visit_date'],$data['visit_time'],$data['comment'],'new']); Logger::log($this->db,'create','bookings',(int)$this->db->lastInsertId()); Flash::set('success','Заявка отправлена'); $this->redirect('/'); }
    private function rows(string $t,int $limit=50): array { return $this->db->query("select * from $t where deleted_at is null and status=1 order by sort_order,id desc limit $limit")->fetchAll(); }
    private function one(string $t,string $slug): ?array { $st=$this->db->prepare("select * from $t where slug=? and deleted_at is null limit 1"); $st->execute([$slug]); return $st->fetch()?:null; }
    private function page(string $slug): ?array { return $this->one('pages',$slug); }
    private function settings(): array { $a=[]; foreach($this->db->query('select setting_key,setting_value from site_settings') as $r)$a[$r['setting_key']]=$r['setting_value']; return $a; }
    private function sitemap(): void { header('Content-Type: application/xml'); echo "<?xml version=\"1.0\"?><urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">"; foreach(['','services','masters','blog','gallery','reviews','contacts','faq'] as $p) echo '<url><loc>'.htmlspecialchars($this->url('/'.$p)).'</loc></url>'; echo '</urlset>'; }
    private function url(string $p): string { return ($this->cfg['app_url']??'').$p; }
    private function redirect(string $to): never { header('Location: '.$to); exit; }
    private function notFound(): never { http_response_code(404); View::site('404',['title'=>'404']); exit; }
}
