<?php
// unset() of a property: with a C++ __unset() the call ended in "Property ... can not be unset" (E_ERROR) right
// after __unset() had run, so no unset() of such a class ever came back. A callback property still cannot be
// unset, now with an Error the script can catch.

$failed = false;
function check(string $label, $actual, $expected): void
{
    global $failed;
    $ok = $actual === $expected;
    if (!$ok) $failed = true;
    printf("%s %-50s %s\n", $ok ? 'ok    ' : 'FAILED', $label, $ok ? '' : 'got ' . var_export($actual, true));
}

$magic = new Magic();
unset($magic->first);
check('unset() reaches __unset() and comes back', $magic->last, 'first');
unset($magic->second);
check('and again', $magic->last, 'second');

try {
    unset($magic->last);
    $error = 'no error';
} catch (Error $e) {
    $error = $e->getMessage();
}
check('a callback property: a catchable Error', $error, 'Cannot unset property Magic::$last');
check('which leaves the property alone', $magic->last, 'second');

$plain = new Plain();
unset($plain->nope);
check('without __unset(): PHP\'s own unset, no error', isset($plain->nope), false);

exit($failed ? 1 : 0);
