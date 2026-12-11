"use strict";

// Питання: confirm -> OK = "Так", Скасувати = "Ні"
const questions = [
  { text: "Тег <form> використовується для створення форми на веб-сторінці?", answer: true },
  { text: "Однорядкове поле вводу тексту створюється тегом <input type=\"text\">?", answer: true },
  { text: "Атрибут maxlength задає максимальну кількість символів у текстовому полі?", answer: true },
  { text: "Атрибут placeholder задає значення, яке завжди надсилається на сервер?", answer: false },
  { text: "Тег <input> обов'язково потребує закриваючого тега </input>?", answer: false }
];

// ---------- Перевірка введених даних (try/catch + throw) ----------
function validateGroup(group) {
  if (group === null) throw new Error("Введення групи скасовано.");
  group = group.trim();
  if (group === "") throw new Error("Назва групи не може бути порожньою.");
  if (!/^[A-Za-zА-Яа-яІіЇїЄєҐґ]{1,6}-?\d{1,3}[A-Za-zА-Яа-яІіЇїЄєҐґ]?$/.test(group)) {
    throw new Error("Невірний формат групи (приклад: КН-21 або 31Б).");
  }
  return group;
}

function validateSurname(surname) {
  if (surname === null) throw new Error("Введення прізвища скасовано.");
  surname = surname.trim();
  if (surname === "") throw new Error("Прізвище не може бути порожнім.");
  if (surname.length < 2) throw new Error("Прізвище занадто коротке.");
  if (!/^[A-Za-zА-Яа-яІіЇїЄєҐґ'’\-\s.]+$/.test(surname)) {
    throw new Error("Прізвище має містити лише літери.");
  }
  return surname;
}

function askUntilValid(promptText, validator) {
  while (true) {
    try {
      return validator(prompt(promptText));
    } catch (e) {
      if (e.message.includes("скасовано")) throw e;   // користувач натиснув "Скасувати"
      alert("Помилка: " + e.message);
    }
  }
}

// ---------- Оцінка (12-бальна шкала) ----------
function calcGrade(correct, total) {
  return Math.round((correct / total) * 12);
}

// ---------- Основна функція ----------
function runTest() {
  const resultDiv = document.getElementById("result");
  resultDiv.innerHTML = "";

  let group, surname;
  try {
    group = askUntilValid("Введіть назву групи:", validateGroup);
    surname = askUntilValid("Введіть своє прізвище:", validateSurname);
  } catch (e) {
    alert(e.message);
    return;
  }

  alert("Вітаємо, " + surname + " (" + group + ")!\n" +
        "Відповідайте на питання: OK = «Так», Скасувати = «Ні».");

  let correct = 0;
  let details = "";

  questions.forEach(function (q, i) {
    const userAnswer = confirm("Питання " + (i + 1) + " з " + questions.length + ":\n\n" +
                               q.text + "\n\nOK = Так, Скасувати = Ні");
    const isRight = userAnswer === q.answer;
    if (isRight) correct++;
    details += '<div class="' + (isRight ? "ok" : "bad") + '">' +
               (i + 1) + ". " + (isRight ? "Правильно" : "Неправильно") + "</div>";
  });

  const grade = calcGrade(correct, questions.length);
  const message = "Студент: " + surname + "\n" +
                  "Група: " + group + "\n" +
                  "Правильних відповідей: " + correct + " з " + questions.length + "\n" +
                  "Оцінка: " + grade + " (з 12)";

  alert("Результати тестування\n\n" + message);

  resultDiv.innerHTML =
    "<h3>Результати тестування</h3>" +
    "<p><b>Студент:</b> " + surname + "<br>" +
    "<b>Група:</b> " + group + "<br>" +
    "<b>Правильних відповідей:</b> " + correct + " з " + questions.length + "<br>" +
    "<b>Оцінка:</b> " + grade + " (з 12)</p>" + details;
}

document.getElementById("startBtn").addEventListener("click", runTest);