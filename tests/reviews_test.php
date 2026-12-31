<?php
require_once __DIR__ . '/../includes/store.php';

test('every part of a review is required and limited', function () {
    same([], review_problems(str_repeat('é', 120), 'Vapi', '1', 'Lovely.'));
    same(['couple', 'location', 'rating', 'message'], array_keys(review_problems(' ', '', '', '')));
    same(['couple', 'location', 'message'], array_keys(review_problems(str_repeat('a', 121), str_repeat('a', 121), '5', str_repeat('a', 1001))));
    foreach (['0', '6', '4.5', '5 '] as $rating) same(['rating'], array_keys(review_problems('A', 'B', $rating, 'C')), $rating);
});
test('the admin lists hidden reviews too, in order', function () {
    fresh_db();
    $r = ['couple'=>'A','location'=>'Vapi','rating'=>5,'message'=>'m','image_path'=>'assets/r.jpg','is_visible'=>false];
    $a = review_save(null, $r);
    $b = review_save(null, ['couple'=>'B','is_visible'=>true] + $r);
    reorder('reviews', [$b, $a]);
    same(['B','A'], array_column(admin_reviews(), 'couple'));
});
