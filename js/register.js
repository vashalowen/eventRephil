// register.js - optional enhancements

document.addEventListener("DOMContentLoaded", () => {
  // Add simple fade-in animation when loaded
  document.body.style.opacity = "0";
  document.body.style.transition = "opacity 0.8s ease-in-out";
  setTimeout(() => {
    document.body.style.opacity = "1";
  }, 100);
});

// Optional: confirm before leaving if fields not empty
window.addEventListener("beforeunload", (e) => {
  const inputs = document.querySelectorAll("input, select");
  let filled = false;
  inputs.forEach(i => { if (i.value.trim()) filled = true; });
  if (filled) {
    e.preventDefault();
    e.returnValue = "";
  }
});
