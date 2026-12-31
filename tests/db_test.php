<?php
test('schema creates every table', function () {
    fresh_db();
    $tables = db()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    sort($tables);
    same(['films','galleries','home_photos','login_attempts','photos','reviews','users'], $tables);
});
test('e escapes quotes and tags', function () { same('&lt;a b=&quot;1&#039;&quot;&gt;', e('<a b="1\'">')); });
