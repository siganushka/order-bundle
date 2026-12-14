<?php

declare(strict_types=1);

return [
    'Out of Stock.' => '“{{ subject }}” 库存数量不足（当前剩余 {{ stock }}）。',
    'This value should be greater than or equal to {{ min }}.' => '该值应大于或等于 {{ min }}。',
    'This value should be less than or equal to {{ max }}.' => '该值应小于或等于 {{ max }}。',
    'The order items should contain {{ limit }} elements or more.' => '订单明细不能为空。',
    'The order items cannot contain duplicates.' => '订单明细不能重复。',
    'The total quantity of {{ subject }} should be greater than or equal to {{ min }}.' => '“{{ subject }}” 的合计数量应大于或等于 {{ min }} 件。',
    'The total quantity of {{ subject }} should be less than or equal to {{ max }}.' => '“{{ subject }}” 的合计数量应小于或等于 {{ max }} 件。',
];
