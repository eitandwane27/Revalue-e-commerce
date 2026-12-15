const form = document.querySelector('.product-form');
const { category, condition_grade, wear_notes, image } = form.elements;
const warning = form.querySelector('.category-warning');
const preview = document.getElementById('preview');
const original = preview.getAttribute('src');
let photoURL;
let previousGroup;

function refreshFields() {
  const group = category.value === 'pants' ? 'pants' : 'tops';
  let discard = !!warning.dataset.original && warning.dataset.original !== group;
  for (const fields of form.querySelectorAll('[data-fit]')) {
    fields.hidden = fields.dataset.fit !== group;
    for (const input of fields.querySelectorAll('input')) {
      // Keep hidden values in a failed postback, without validating them as active fields.
      input.readOnly = fields.hidden;
      if (fields.hidden && input.value !== '') discard = true;
    }
  }
  warning.hidden = !discard;
  const confirmation = warning.querySelector('input');
  confirmation.required = discard;
  if (!discard || group !== previousGroup) confirmation.checked = false;
  previousGroup = group;
  wear_notes.required = ['Good', 'Fair'].includes(condition_grade.value);
}
form.addEventListener('change', refreshFields);
window.addEventListener('pageshow', refreshFields);
refreshFields();
image.addEventListener('change', () => {
  if (photoURL) URL.revokeObjectURL(photoURL);
  photoURL = image.files[0] ? URL.createObjectURL(image.files[0]) : null;
  preview.hidden = !photoURL && !original;
  if (!preview.hidden) preview.src = photoURL || original;
});
