<?php
require __DIR__ . '/bootstrap.php';
check($db->query("SHOW COLUMNS FROM inventory LIKE 'condition_grade'")->num_rows === 1, 'missing listing facts');
require __DIR__ . '/../../revalue/config/listing.php';
check(listingFacts([], 'modern', true)['condition_grade'] === null, 'legacy');
$valid = ['condition_grade' => 'Excellent', 'chest_width' => '21.5'];
check(listingFacts($valid, 'modern')['chest_width'] === '21.5', 'width');
foreach (['0', '-1', '120.1', '2.33', '3e2', ['2']] as $bad) {
    expectFailure(fn() => listingFacts(['chest_width' => $bad] + $valid, 'vintage'), 'inches');
}
expectFailure(fn() => listingFacts([], 'modern'), 'condition');
expectFailure(fn() => listingFacts(['condition_grade'=>'Good'], 'pants'), 'wear');
expectFailure(fn() => listingFacts(['wear_notes'=>str_repeat('a', 501)] + $valid, 'modern'), '500');
expectFailure(fn() => listingFacts($valid, 'pants', false, $valid + ['category'=>'jackets']), 'confirm');
expectFailure(fn() => listingFacts($valid, 'pants'), 'confirm');
expectFailure(fn() => listingFacts($valid, 'pants', true, ['category'=>'modern']), 'confirm');
$pants = listingFacts(['confirm_change'=>'1', 'inseam'=>'31'] + $valid, 'pants', false, $valid + ['category'=>'jackets']);
check($pants['chest_width'] === null && $pants['inseam'] === '31', 'group switch');
importSql($db, __DIR__ . '/listing_fixture.sql');
check($db->query('SELECT chest_width FROM inventory WHERE id=106')->fetch_row()[0] === '21.5', 'fixture');
$db->query('RENAME TABLE inventory TO fresh_inventory');
$db->query('CREATE TABLE inventory (id INT PRIMARY KEY, price INT)');
$db->query('INSERT INTO inventory VALUES (1,300)');
importSql($db, __DIR__ . '/../../database/migrations/005_listing_details.sql');
$row = $db->query('SELECT * FROM inventory')->fetch_assoc();
check(count($row) === 10 && $row['price'] === '300' && $row['condition_grade'] === null, 'legacy upgrade');
echo "Listing tests passed\n";
