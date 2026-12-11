"use strict";

const form = document.getElementById("studentForm");
const facultyInput = document.getElementById("faculty");
const nameInput = document.getElementById("name");
const zkInput = document.getElementById("zk");
const messages = document.getElementById("messages");

function checkFaculty(value) {
  const re = /^С-т ([А-ЯІЇЄҐ]{2,4}-\d{2}), ф[\s-]т: ([А-ЯІЇЄҐ][А-Яа-яІіЇїЄєҐґ]{1,9})$/;
  const result = value.match(re);
  if (result === null) {
    return "Поле «Факультет і група»: неправильний формат. " +
           "Приклад: С-т КН-21, ф т: ФІТ";
  }
  return null;
}

function checkName(value) {
  const re = new RegExp("^(?:" + nameInput.pattern + ")$", "u");
  const result = re.exec(value);
  if (result === null) {
    return "Поле «Ім'я студента»: неправильний формат. " +
           "Приклад: І.О. Прізвище Шевченко";
  }
  return null;
}

function checkZk(value) {
  const re = new RegExp("^ЗК № (\\d{6,8}), (\\+380\\d{9})$");
  const result = re.exec(value);
  if (result === null) {
    return "Поле «ЗК і телефон»: неправильний формат. " +
           "Приклад: ЗК № 12345678, +380501234567";
  }
  return null;
}

function validateField(input, checker, label) {
  const value = input.value.trim();
  input.classList.remove("valid", "invalid");

  if (value === "") {
    input.classList.add("invalid");
    return "Поле «" + label + "» не заповнене.";
  }
  const error = checker(value);
  input.classList.add(error ? "invalid" : "valid");
  return error;
}

form.addEventListener("submit", function (event) {
  event.preventDefault();

  const errors = [
    validateField(facultyInput, checkFaculty, "Факультет і група"),
    validateField(nameInput, checkName, "Ім'я студента"),
    validateField(zkInput, checkZk, "ЗК і телефон")
  ].filter(function (e) { return e !== null; });

  messages.innerHTML = "";

  if (errors.length > 0) {
    errors.forEach(function (text) {
      const p = document.createElement("p");
      p.className = "error";
      p.textContent = text;
      messages.appendChild(p);
    });
    return;
  }

  const p = document.createElement("p");
  p.className = "success";
  p.textContent = "Дані правильні. Завантаження сторінки...";
  messages.appendChild(p);

  window.location.href = "success.html";
});

form.addEventListener("reset", function () {
  messages.innerHTML = "";
  [facultyInput, nameInput, zkInput].forEach(function (input) {
    input.classList.remove("valid", "invalid");
  });
});