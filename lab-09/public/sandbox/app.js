const MAX_BYTES = 5_000_000;
const ALLOWED = ['image/jpeg', 'image/png', 'image/webp'];

const form = document.getElementById('upload-form');
const input = document.getElementById('file-input');
const dropzone = document.getElementById('dropzone');
const previewWrap = document.getElementById('preview-wrap');
const preview = document.getElementById('preview');
const statusEl = document.getElementById('status');
const submit = document.getElementById('submit');
const result = document.getElementById('result');
const resultImage = document.getElementById('result-image');
const resultJson = document.getElementById('result-json');

let selectedFile = null;

function humanSize(bytes) {
  if (bytes < 1024) return `${bytes} Б`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} КБ`;
  return `${(bytes / (1024 * 1024)).toFixed(2)} МБ`;
}

function setStatus(text, kind = '') {
  statusEl.textContent = text;
  statusEl.className = `status ${kind}`.trim();
}

function validate(file) {
  if (!ALLOWED.includes(file.type)) return 'Разрешены только JPEG, PNG и WebP.';
  if (file.size > MAX_BYTES) return 'Файл больше 5 МБ.';
  return null;
}

function selectFile(file) {
  if (!file) return;

  const problem = validate(file);
  if (problem) {
    selectedFile = null;
    submit.disabled = true;
    previewWrap.hidden = true;
    setStatus(problem, 'error');
    return;
  }

  selectedFile = file;
  submit.disabled = false;
  setStatus('');

  document.getElementById('meta-name').textContent = file.name;
  document.getElementById('meta-type').textContent = file.type;
  document.getElementById('meta-size').textContent = humanSize(file.size);

  const reader = new FileReader();
  reader.onload = () => {
    preview.src = reader.result;
    previewWrap.hidden = false;
  };
  reader.readAsDataURL(file);
}

input.addEventListener('change', () => selectFile(input.files[0]));

['dragenter', 'dragover'].forEach((type) => {
  dropzone.addEventListener(type, (event) => {
    event.preventDefault();
    dropzone.classList.add('dragover');
  });
});

['dragleave', 'drop'].forEach((type) => {
  dropzone.addEventListener(type, (event) => {
    event.preventDefault();
    dropzone.classList.remove('dragover');
  });
});

dropzone.addEventListener('drop', (event) => {
  const file = event.dataTransfer.files[0];
  if (file) selectFile(file);
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (!selectedFile) return;

  submit.disabled = true;
  setStatus('Загружаем…');

  const body = new FormData();
  body.append('file', selectedFile);

  try {
    const response = await fetch('/api/media', {
      method: 'POST',
      body,
      headers: { Accept: 'application/json' },
    });
    const data = await response.json();

    if (!response.ok) {
      setStatus(data.detail || 'Не удалось загрузить файл.', 'error');
      return;
    }

    setStatus('Готово.', 'ok');
    resultJson.textContent = JSON.stringify(data, null, 2);
    resultImage.src = data.url;
    result.hidden = false;
  } catch (error) {
    setStatus('Ошибка сети. Попробуйте ещё раз.', 'error');
  } finally {
    submit.disabled = false;
  }
});
