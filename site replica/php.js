document.addEventListener("DOMContentLoaded", () => {
 const button=document.getElementById("dark-mode-toggle");
 if(localStorage.getItem("urbanbasket-theme")==="dark") document.body.classList.add("dark-mode");
 if(button){const label=()=>button.textContent=document.body.classList.contains("dark-mode")?"☀️ Light Mode":"🌙 Dark Mode";label();button.addEventListener("click",()=>{document.body.classList.toggle("dark-mode");localStorage.setItem("urbanbasket-theme",document.body.classList.contains("dark-mode")?"dark":"light");label();});}
 document.querySelectorAll("form[data-confirm]").forEach(form=>form.addEventListener("submit",event=>{if(!confirm(form.dataset.confirm||"Continue?"))event.preventDefault();}));
});