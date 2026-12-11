"use strict";

const PAIR_LAYERS = [2, 3];

const layers = [
  document.getElementById("layer1"),
  document.getElementById("layer2"),
  document.getElementById("layer3")
];
const comment = document.getElementById("comment");
const help = document.getElementById("help");

function showLayers(numbers) {
  layers.forEach(function (layer, i) {
    layer.style.display = numbers.indexOf(i + 1) !== -1 ? "block" : "none";
  });
}

function showComment() { comment.style.display = "block"; }
function hideComment() { comment.style.display = "none"; }

function toggleHelp() {
  help.style.display = (help.style.display === "block") ? "none" : "block";
}

const pressed = new Set();

function keyId(e) {
  if (e.code === "BracketRight" || e.key === "ї" || e.key === "Ї") return "L";
  if (/^Digit[1-4]$/.test(e.code)) return e.code.charAt(5);
  return null;
}

function checkCombination() {
  if (!pressed.has("L")) return;
  if (pressed.has("1")) showLayers([1]);      
  else if (pressed.has("2")) showLayers([2]); 
  else if (pressed.has("3")) showLayers([3]);
  else if (pressed.has("4")) showLayers(PAIR_LAYERS);
}

document.addEventListener("keydown", function (e) {
  if (e.key === "F1") {
    e.preventDefault();
    toggleHelp();
    return;
  }
  if (e.key === "Alt") {
    e.preventDefault(); 
    showComment();
    return;
  }
  if (e.key === "Control") {
    hideComment();
    return;
  }

  const id = keyId(e);
  if (id) {
    pressed.add(id);
    checkCombination();
  }
});

document.addEventListener("keyup", function (e) {
  const id = keyId(e);
  if (id) pressed.delete(id);
});

window.addEventListener("blur", function () { pressed.clear(); });

showLayers([1, 2, 3]);