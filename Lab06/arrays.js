"use strict";

const output = document.getElementById("output");

// Вивід блоку на екран
function show(title, content) {
  const block = document.createElement("div");
  block.className = "block";
  block.innerHTML = "<h2>" + title + "</h2><pre></pre>";
  block.querySelector("pre").textContent = content;
  output.appendChild(block);
}

function fmt(value) {
  return JSON.stringify(value, null, 2);
}

// ============ 1. Індексний масив при оголошенні (5 чисел + 5 рядків) ============
const arr = [12, "яблуко", 3.14, "банан", -7, "ківі", 0.5, "апельсин", 100, "виноград"];
show("1. Індексний масив, створений при оголошенні", fmt(arr));

// ============ 2. Метод push() ============
arr.push(25.75, "диня");
show("2. Масив після виконання push(25.75, \"диня\")", fmt(arr));

// ============ 3. Типи елементів + середня довжина рядків ============
const typesInfo = arr.map(function (item, i) {
  return "[" + i + "] " + JSON.stringify(item) + " -> " + typeof item;
}).join("\n");

const strings = arr.filter(function (item) { return typeof item === "string"; });
const totalLength = strings.reduce(function (sum, s) { return sum + s.length; }, 0);
const avgLength = totalLength / strings.length;

show("3. Типи елементів масиву та середня довжина рядків",
  typesInfo + "\n\nРядки: " + strings.join(", ") +
  "\nСумарна довжина: " + totalLength +
  "\nКількість рядків: " + strings.length +
  "\nСередня довжина рядків: " + avgLength.toFixed(2));

// ============ 4. Асоціативний масив (об'єкт) + ключ, перший за алфавітом ============
const assoc = {
  mango: 45,
  apple: 20,
  cherry: 60,
  banana: 30,
  zucchini: 15,
  date: 80
};
show("4. Асоціативний масив", fmt(assoc));

const firstKey = Object.keys(assoc).sort(function (a, b) {
  return a.localeCompare(b);
})[0];
show("4.1 Ключ, перший за алфавітом",
  "Ключі: " + Object.keys(assoc).join(", ") +
  "\nВідсортовані: " + Object.keys(assoc).sort().join(", ") +
  "\nПерший за алфавітом: " + firstKey + " (значення: " + assoc[firstKey] + ")");

// ============ 5. Багатовимірний асоціативний масив ============
const students = {
  student1: { name: "Іван",  group: "КН-21", marks: { math: 90, physics: 85 } },
  student2: { name: "Марія", group: "КН-22", marks: { math: 95, physics: 88 } },
  student3: { name: "Олег",  group: "КН-21", marks: { math: 78, physics: 92 } }
};

let multiText = fmt(students) + "\n\nПеребір:\n";
for (const key in students) {
  const s = students[key];
  multiText += key + ": " + s.name + ", " + s.group +
               ", математика = " + s.marks.math +
               ", фізика = " + s.marks.physics + "\n";
}
show("5. Багатовимірний асоціативний масив", multiText);

// ============ 6. Назва та версія браузера ============
function getBrowserInfo() {
  const ua = navigator.userAgent;
  const rules = [
    { name: "Microsoft Edge", regex: /Edg\/([\d.]+)/ },
    { name: "Opera",          regex: /OPR\/([\d.]+)/ },
    { name: "Firefox",        regex: /Firefox\/([\d.]+)/ },
    { name: "Chrome",         regex: /Chrome\/([\d.]+)/ },
    { name: "Safari",         regex: /Version\/([\d.]+).*Safari/ }
  ];
  for (const rule of rules) {
    const match = ua.match(rule.regex);
    if (match) return { name: rule.name, version: match[1] };
  }
  return { name: "Невідомий браузер", version: "—" };
}

const browser = getBrowserInfo();
show("6. Поточний браузер",
  "Назва: " + browser.name + "\nВерсія: " + browser.version +
  "\n\nuserAgent: " + navigator.userAgent);