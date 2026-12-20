<style>
#gr-menu-switch{display:none!important}
@media screen and (max-width:760px){
 body.gr-customer-shell,body.gr-admin{--rail:0px;--admin-side:0px;display:block!important}
 body.gr-customer-shell:is(.gr-customer-shell)>:is(main,.container,.gr-main),
 body.gr-admin:is(.gr-admin)>main{margin:0!important;width:100%!important;min-width:0!important;padding:16px!important;box-sizing:border-box!important}
 body:is(.gr-admin,.gr-customer-shell) :is(#gr-fixed-sidebar,#gr-admin-sidebar){
  position:sticky!important;inset:0 auto auto 0!important;width:100%!important;height:auto!important;
  max-height:85vh!important;max-height:85dvh!important;overflow:auto!important;
  padding:9px 14px!important;background:#10241d!important;border:0!important;border-bottom:1px solid #305143!important;
  display:grid!important;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:0 8px;z-index:1000}
 body #gr-fixed-sidebar .gr-fixed-brand,body #gr-admin-sidebar .gr-admin-brand{width:128px!important;max-width:100%!important;margin:0!important;height:auto!important}
 body #gr-admin-sidebar .gr-admin-label{display:none}
 body #gr-admin-sidebar nav span{display:inline!important}
 body :is(#gr-admin-sidebar,#gr-fixed-sidebar) nav{grid-column:1/-1;padding:8px 0!important}
 body :is(#gr-admin-sidebar,#gr-fixed-sidebar) nav a{font-size:14px!important;justify-content:flex-start!important;padding:9px 12px!important;min-height:44px!important;white-space:normal!important}
 body :is(#gr-admin-sidebar,#gr-fixed-sidebar) #gr-menu-switch{
  display:flex!important;align-items:center;justify-content:center;gap:8px;width:auto!important;min-height:44px;
  font:600 14px system-ui!important;color:#b5f8d4!important;background:#1b3c2c!important;
  border:1px solid #47745a!important;padding:8px 14px!important;border-radius:12px!important;margin:0!important}
 body :is(#gr-admin-sidebar,#gr-fixed-sidebar) #gr-menu-switch[aria-expanded=false]+nav{display:none!important}
 body #gr-menu-switch:focus-visible{outline:3px solid #86f6b4;outline-offset:2px}
}
</style>
<script>
(() => {
 const bar = document.querySelector('#gr-fixed-sidebar, #gr-admin-sidebar');
 if (!bar) return;
 const nav = bar.querySelector('nav'), toggle = document.createElement('button');
 nav.id='gr-menu-links';
 toggle.type='button';
 toggle.id='gr-menu-switch';
 toggle.setAttribute('aria-controls',nav.id);
 function setOpen(show) {
   toggle.setAttribute('aria-expanded',String(show));
   toggle.textContent = show ? '×  Tutup' : '☰  Menu';
   bar.scrollTop=0;
 }
 setOpen(false);
 nav.before(toggle);
 toggle.addEventListener('click',()=>setOpen(toggle.getAttribute('aria-expanded')!=='true'));
 document.addEventListener('keydown',event=>{
   if(event.key==='Escape' && toggle.offsetWidth && toggle.getAttribute('aria-expanded')==='true'){
     setOpen(false);
     toggle.focus();
   }
 });
 document.addEventListener('click',event=>{if(!bar.contains(event.target)) setOpen(false);});
 window.addEventListener('pageshow',()=>setOpen(false));
})();
</script>
<link rel="stylesheet" href="../assets/css/antarmuka-v9.css">
<script defer src="../assets/antarmuka-v9.js?v=10"></script>
