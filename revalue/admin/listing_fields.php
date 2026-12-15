<?php if (!isset($product, $allowUnknown)) exit; ?>
<div class="form-group">
  <label for="condition_grade">Condition</label>
  <select id="condition_grade" name="condition_grade" <?= $allowUnknown ? '' : 'required' ?>>
    <option value=""><?= $allowUnknown ? 'Not recorded' : 'Choose condition' ?></option>
    <?php foreach (CONDITION_GRADES as $grade=>$guide): ?>
      <option value="<?= $grade ?>" <?= $value('condition_grade') === $grade ? 'selected' : '' ?>><?= $grade ?> · <?= $guide ?></option>
    <?php endforeach ?>
  </select>
</div>
<div class="form-group">
  <label for="wear_notes">Wear and repairs</label>
  <textarea id="wear_notes" name="wear_notes" rows="3" maxlength="500" aria-describedby="wear-help"><?= $escape($value('wear_notes')) ?></textarea>
  <small id="wear-help">Required for Good or Fair. Mention stains, fading, loose seams or repairs.</small>
</div>
<?php foreach (['tops'=>TOP_MEASURES, 'pants'=>PANTS_MEASURES] as $group=>$measures): ?>
  <fieldset data-fit="<?= $group ?>">
    <legend><?= $group === 'pants' ? 'Pants and shorts' : 'Tops and outerwear' ?> · inches</legend>
    <p>Lay flat without stretching. <?= $group === 'pants'
      ? 'Measure across the waistband, from crotch to front waistband and down the inside seam.'
      : 'Measure across the armpits, from back collar to hem and from shoulder seam to cuff.' ?> Leave unknown measurements blank.</p>
    <div class="measure-grid">
      <?php foreach ($measures as $key=>$label): ?>
        <div class="form-group">
          <label for="<?= $key ?>"><?= $label ?></label>
          <input type="number" min="0.1" max="120" step="0.1" inputmode="decimal" id="<?= $key ?>" name="<?= $key ?>" value="<?= $escape($value($key)) ?>">
        </div>
      <?php endforeach ?>
    </div>
  </fieldset>
<?php endforeach ?>
<label class="category-warning" data-original="<?= $editing && measuredFit($product) ? ($product['category'] === 'pants' ? 'pants' : 'tops') : '' ?>">
  <input type="checkbox" name="confirm_change" value="1">
  Discard measurements for the other garment type when saving.
</label>
