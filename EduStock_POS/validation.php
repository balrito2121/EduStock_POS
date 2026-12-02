<?php
// Parse integer quantities and non-negative monetary amounts without trusting browser values.
function positive_int($value, int $min = 1, int $max = 100000000): int {
    $n = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($n === false || is_bool($value)) throw new InvalidArgumentException('Invalid quantity or identifier.');
    return $n;
}
function money_cents($value): int {
    if (!is_int($value) && !is_float($value) && !is_string($value)) throw new InvalidArgumentException('Invalid monetary amount.');
    if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 9999999999.99) throw new InvalidArgumentException('Invalid monetary amount.');
    return (int)round((float)$value * 100);
}
