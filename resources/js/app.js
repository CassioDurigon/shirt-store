import 'bootstrap';
document.querySelectorAll('[data-gallery]').forEach(button=>button.addEventListener('click',()=>{const main=document.getElementById('main-photo');main.src=button.dataset.gallery;}));
document.querySelectorAll('[data-mask]').forEach(input=>input.addEventListener('input',()=>{let v=input.value.replace(/\D/g,'');if(input.dataset.mask==='cpf'){v=v.slice(0,11).replace(/^(\d{3})(\d)/,'$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/,'$1.$2.$3').replace(/(\d{3})(\d{1,2})$/,'$1-$2');}if(input.dataset.mask==='cep')v=v.slice(0,8).replace(/^(\d{5})(\d)/,'$1-$2');if(input.dataset.mask==='phone')v=v.slice(0,11).replace(/^(\d{2})(\d)/,'($1) $2').replace(/(\d{5})(\d{1,4})$/,'$1-$2');input.value=v;}));
document.querySelectorAll('img[data-fallback]').forEach(img=>{
    const fallback=()=>{if(img.src!==img.dataset.fallback)img.src=img.dataset.fallback;};
    img.addEventListener('error',fallback);
    if(img.complete && img.naturalWidth===0)fallback();
});
document.querySelectorAll('form[data-once]').forEach(form=>form.addEventListener('submit',()=>{if(form.checkValidity()){const b=form.querySelector('[type="submit"]');if(b){b.disabled=true;b.textContent='Processando…';}}}));
window.addEventListener('pageshow',()=>document.querySelectorAll('form[data-once] [type="submit"]').forEach(button=>{
    if(button.dataset.originalLabel)button.textContent=button.dataset.originalLabel;
    else button.dataset.originalLabel=button.textContent;
    button.disabled=false;
}));
