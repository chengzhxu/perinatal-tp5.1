<?php

return [

    'common' => [
        1  => ['value1' => 50, 'value2' => 110],
        2  => ['value1' => 50, 'value2' => 110],
        3  => ['value1' => 50, 'value2' => 80],
        4  => ['value1' => 50, 'value2' => 60],
        5  => ['value1' => 50, 'value2' => 70],
        6  => ['value1' => 50, 'value2' => 50],
        7  => ['value1' => 1, 'value2' => 1],
        8  => ['value1' => 1, 'value2' => 1],
        9  => ['value1' => 1, 'value2' => 1],
        10 => ['value1' => 1, 'value2' => 1],
        17 => ['value1' => 1, 'value2' => 1],
        18 => ['value1' => 200, 'value2' => 25],
        19 => ['value1' => 200, 'value2' => 25],
        20 => ['value1' => 200, 'value2' => 250],
        21 => ['value1' => 20, 'value2' => 60],
        22 => ['value1' => 20, 'value2' => 45],
        23 => ['value1' => 20, 'value2' => 380],
        24 => ['value1' => 1, 'value2' => 1],
        38 => ['value1' => 50, 'value2' => 390]
    ],

    'late' => [
        'oil'           => '25克',
        'milk'          => '300~500克',
        'bean'          => '20克',
        'nuts'          => '10克',
        'meatEgg'       => '175~225克',
        'vegetables'    => '400~500克',
        'useVegetables' => '新鲜绿叶蔬菜或红黄色蔬菜占2/3以上',
        'fruit'         => '200~350克',
        'grainsBeans'   => '225~275克',
        'potatoClass'   => '75克',
        'salt'          => '5克',

    ],

    'early' => [
        'oil'           => '25克',
        'milk'          => '300克',
        'bean'          => '15克',
        'nuts'          => '10克',
        'meatEgg'       => '130~180克',
        'vegetables'    => '300~500克',
        'useVegetables' => '新鲜绿叶蔬菜或红黄色蔬菜占2/3以上',
        'fruit'         => '200~300克',
        'grainsBeans'   => '200~250克',
        'potatoClass'   => '50克',
        'salt'          => '5克',
    ],

    'middle' => [
        'oil'           => '25克',
        'milk'          => '300~500克',
        'bean'          => '120克',
        'nuts'          => '10克',
        'meatEgg'       => '150~200克',
        'vegetables'    => '400~500克',
        'useVegetables' => '新鲜绿叶蔬菜或红黄色蔬菜占2/3以上',
        'fruit'         => '200~300克',
        'grainsBeans'   => '200~250克',
        'potatoClass'   => '75克',
        'salt'          => '5克',
    ],

    'analysis' => [
        'early'  => [
            'bean'        => [15, 15],
            'milk'        => [300, 300],
            'meatEgg'     => [130, 180],
            'oil'         => [25, 25],
            'fruit'       => [200, 300],
            'vegetables'  => [300, 500],
            'grainsBeans' => [200, 250],
            'potatoClass' => [50, 50],
            'salt'        => [5, 5],
            'nuts'        => [10, 10],
        ],
        'middle' => [
            'bean'        => [20, 120],
            'milk'        => [300, 500],
            'meatEgg'     => [150, 200],
            'oil'         => [25, 25],
            'fruit'       => [200, 300],
            'vegetables'  => [400, 500],
            'grainsBeans' => [200, 250],
            'potatoClass' => [75, 75],
            'salt'        => [5, 5],
            'nuts'        => [10, 10],
        ],
        'late'   => [
            'bean'        => [20, 120],
            'milk'        => [300, 500],
            'meatEgg'     => [175, 225],
            'oil'         => [25, 25],
            'fruit'       => [200, 350],
            'vegetables'  => [400, 500],
            'grainsBeans' => [225, 275],
            'potatoClass' => [75, 75],
            'salt'        => [5, 5],
            'nuts'        => [10, 10],
        ],
    ]

];