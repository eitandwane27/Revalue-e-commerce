<?php
class ListingException extends RuntimeException {}

const CONDITION_GRADES = [
    'Like new' => 'No visible wear',
    'Excellent' => 'Minimal signs of use',
    'Good' => 'Visible wear',
    'Fair' => 'Pronounced wear or repairs',
];
const TOP_MEASURES = ['chest_width'=>'Chest width', 'back_length'=>'Back length', 'sleeve_length'=>'Sleeve length'];
const PANTS_MEASURES = ['waist_width'=>'Waist width', 'rise'=>'Front rise', 'inseam'=>'Inseam'];

function measurementLabels(string $category): array
{
    return $category === 'pants' ? PANTS_MEASURES : TOP_MEASURES;
}

function listingFacts(array $input, string $category, bool $allowUnknown = false, array $previous = []): array
{
    $grade = $input['condition_grade'] ?? '';
    if (!is_string($grade) || (!isset(CONDITION_GRADES[$grade]) && !($allowUnknown && $grade === ''))) {
        throw new ListingException('Choose the condition of this piece.');
    }
    $notes = $input['wear_notes'] ?? '';
    if (!is_string($notes) || mb_strlen(trim($notes)) > 500) {
        throw new ListingException('Use up to 500 characters for wear notes.');
    }
    $notes = trim($notes);
    if (in_array($grade, ['Good', 'Fair'], true) && $notes === '') {
        throw new ListingException('Describe the wear or repairs for this condition.');
    }
    $facts = ['condition_grade' => $grade ?: null, 'wear_notes' => $notes === '' ? null : $notes];
    $active = measurementLabels($category);
    foreach (TOP_MEASURES + PANTS_MEASURES as $key => $label) {
        $facts[$key] = null;
        if (!isset($active[$key])) {
            if ((isset($previous[$key]) || ($input[$key] ?? '') !== '') && ($input['confirm_change'] ?? '') !== '1') {
                throw new ListingException('Please confirm removal of the previous measurements.');
            }
            continue;
        }
        $value = $input[$key] ?? '';
        if ($value === '') continue;
        if (!is_string($value) || !preg_match('/^\d{1,3}(?:\.\d)?$/D', $value) || (float)$value <= 0 || (float)$value > 120) {
            throw new ListingException("$label must be 0.1 to 120 inches, with at most one decimal place.");
        }
        $facts[$key] = $value;
    }
    return $facts;
}

function measuredFit(array $item): array
{
    $fit = [];
    foreach (measurementLabels($item['category']) as $key => $label) {
        if (isset($item[$key])) {
            $fit[$label] = (float)$item[$key] . ' in';
        }
    }
    return $fit;
}
