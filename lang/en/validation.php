<?php
/*
 * 版权所有 (c) 2026 XTZDDJ · 微信 XTZDDJ · QQ 248197309/68822685 · admin@djkz.top
 * 商业授权条件：保留本署名。移除/篡改署名即授权终止并构成侵权。
 */


return [
    'required' => 'The :attribute field is required.',
    'unique' => 'The :attribute has already been taken.',
    'numeric' => 'The :attribute must be a number.',
    'integer' => 'The :attribute must be an integer.',
    'min' => [
        'numeric' => 'The :attribute must be at least :min.',
        'string' => 'The :attribute must be at least :min characters.',
    ],
    'max' => [
        'numeric' => 'The :attribute must not be greater than :max.',
        'string' => 'The :attribute must not be greater than :max characters.',
        'file' => 'The :attribute must not be greater than :max kilobytes.',
    ],
    'in' => 'The selected :attribute is invalid.',
    'regex' => 'The :attribute format is invalid.',
    'url' => 'The :attribute must be a valid URL.',
    'file' => 'The :attribute must be a file.',
    'mimes' => 'The :attribute must be a file of type: :values.',
    'array' => 'The :attribute must be an array.',
    'boolean' => 'The :attribute must be true or false.',
    'exists' => 'The selected :attribute is invalid.',
    'string' => 'The :attribute must be a string.',
    'attributes' => [
        'name' => 'product name',
        'slug' => 'slug',
        'type' => 'product type',
        'price' => 'base price',
        'version' => 'version',
        'file' => 'package ZIP',
    ],
];