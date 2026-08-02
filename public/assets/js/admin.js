document.addEventListener('submit',e=>{if(e.submitter?.textContent==='Del'&&!confirm('Удалить запись?'))e.preventDefault();});
