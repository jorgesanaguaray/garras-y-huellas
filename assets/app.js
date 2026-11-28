'use strict';
(() => {
  const toggle=document.getElementById('menu-toggle');
  const sidebar=document.querySelector('.sidebar');
  if(toggle && sidebar){
    toggle.addEventListener('click',()=>sidebar.classList.toggle('open'));
    document.addEventListener('click',e=>{if(sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target!==toggle)sidebar.classList.remove('open');});
  }
  document.querySelectorAll('input[type="date"],input[type="datetime-local"]').forEach(i=>{
     i.addEventListener('change',()=>i.setCustomValidity(''));
  });
})();
