"use strict";

function log(text) {
  const box = document.getElementById("log");
  const time = new Date().toLocaleTimeString();
  box.textContent += "[" + time + "] " + text + "\n";
  box.scrollTop = box.scrollHeight;
}

const initialImg = (function () {
  const img = document.getElementById("img1");
  return {
    width: img.getAttribute("width"),
    height: img.getAttribute("height"),
    alt: img.getAttribute("alt"),
    title: img.getAttribute("title")
  };
})();
function changeImage() {
  const img = document.getElementById("img1");

  img.setAttribute("width", "300");
  img.setAttribute("height", "225");
  img.setAttribute("alt", "Змінений опис");
  img.setAttribute("title", "Змінена підказка");

  img.setAttribute("style", "border: 5px solid #e53935; border-radius: 12px;");

  let styleTag = document.getElementById("dynamicStyle");
  if (!styleTag) {
    styleTag = document.createElement("style");
    styleTag.id = "dynamicStyle";
    document.head.appendChild(styleTag);
  }
  styleTag.textContent =
    "#img1 { box-shadow: 0 0 20px 6px rgba(229, 57, 53, 0.6); filter: hue-rotate(120deg); }";

  log("dblclick: властивості IMG змінено (атрибути, style, <style>), доступ за id");
}

const imgByTag = document.getElementsByTagName("img")[0];

imgByTag.onmouseout = function () {
  imgByTag.setAttribute("width", initialImg.width);
  imgByTag.setAttribute("height", initialImg.height);
  imgByTag.setAttribute("alt", initialImg.alt);
  imgByTag.setAttribute("title", initialImg.title);

  imgByTag.removeAttribute("style");

  const styleTag = document.getElementById("dynamicStyle");
  if (styleTag) {
    styleTag.remove();
  }

  log("mouseout: початкові властивості IMG відновлено, доступ за позначкою");
};

document.addEventListener("contextmenu", function (event) {
  event.preventDefault(); 

  const tables = document.getElementsByTagName("table");
  const colors = ["#ffe0b2", "#c8e6c9", "#bbdefb", "#f8bbd0", "#ffffff"];
  const color = colors[Math.floor(Math.random() * colors.length)];

  for (let i = 0; i < tables.length; i++) {
    tables[i].style.backgroundColor = color;
  }

  log("contextmenu: колір фону " + tables.length + " таблиць змінено на " + color);
}, false);


function errorHandler(event) {
  if (event instanceof ErrorEvent) {
    log("ERROR (скрипт): " + event.message +
        " | рядок: " + event.lineno + ", колонка: " + event.colno);
  } else if (event.target && event.target.tagName === "IMG") {
    log("ERROR (ресурс): не вдалося завантажити зображення " + event.target.src);
  }
}

window.addEventListener("error", errorHandler, true);


document.getElementById("btnRuntime").addEventListener("click", function () {
  nonExistentFunction();
});

document.getElementById("btnImage").addEventListener("click", function () {
  const broken = new Image();
  broken.src = "no-such-image-" + Date.now() + ".png";
});

log("Сторінку завантажено. Двічі клікніть по зображенню, права кнопка миші змінює таблиці.");