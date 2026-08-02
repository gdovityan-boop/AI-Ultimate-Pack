(() => {
  const page = document.querySelector('.settings-page');
  const flash = document.querySelector('#flash');
  if (!page || !flash) return;

  const token = page.dataset.csrf;
  const timers = new Map();

  const showFlash = (message, type = 'success') => {
    flash.textContent = message;
    flash.className = `flash ${type}`;
    window.setTimeout(() => flash.className = 'flash', 3500);
  };

  const setStatus = (field, message, type = 'saving') => {
    const status = field.querySelector('.field-status');
    if (!status) return;
    status.textContent = message;
    status.dataset.state = type;
  };

  const saveField = async (input) => {
    const field = input.closest('.field');
    const key = input.name;
    const form = new FormData();
    form.append('csrf_token', token);
    form.append('key', key);
    form.append('value', input.value);
    setStatus(field, 'Сохранение…');

    const response = await fetch('/admin/settings/save.php', { method: 'POST', body: form, headers: { 'X-CSRF-Token': token } });
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'Ошибка сохранения');
    setStatus(field, 'Сохранено', 'saved');
    showFlash(data.message);
  };

  const uploadFile = async (input) => {
    if (!input.files.length) return;
    const field = input.closest('.field');
    const form = new FormData();
    form.append('csrf_token', token);
    form.append('key', input.name);
    form.append('file', input.files[0]);
    setStatus(field, 'Загрузка…');

    const response = await fetch('/admin/settings/upload.php', { method: 'POST', body: form, headers: { 'X-CSRF-Token': token } });
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'Ошибка загрузки');

    const hidden = field.querySelector(`input[type="hidden"][name="${CSS.escape(input.name)}"]`);
    const preview = field.querySelector('.preview');
    if (hidden) hidden.value = data.path;
    if (preview) {
      preview.src = data.path;
      preview.hidden = false;
    }
    setStatus(field, 'Файл загружен', 'saved');
    showFlash(data.message);
  };

  document.querySelectorAll('input:not([type="file"]):not([type="hidden"]), textarea').forEach((input) => {
    input.addEventListener('input', () => {
      window.clearTimeout(timers.get(input));
      timers.set(input, window.setTimeout(() => {
        saveField(input).catch((error) => {
          setStatus(input.closest('.field'), error.message, 'error');
          showFlash(error.message, 'error');
        });
      }, 650));
    });
  });

  document.querySelectorAll('input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      uploadFile(input).catch((error) => {
        setStatus(input.closest('.field'), error.message, 'error');
        showFlash(error.message, 'error');
      });
    });
  });
})();
