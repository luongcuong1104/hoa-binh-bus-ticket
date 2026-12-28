<?php

namespace App\Services;

class VehicleTemplateService
{
    /**
     * Danh sách 6 loại xe chuẩn theo đặc tả
     */
    public static function getTemplates(): array
    {
        return [
            'Xe ghế ngồi 16 chỗ' => [
                'name' => 'Xe ghế ngồi 16 chỗ',
                'category' => 'seat',
                'floors' => 1,
                'total_seats' => 15, // 15 ghế khách + 1 tài xế
                'desc' => '1 Tầng, 15 ghế khách (Ghế 1-2 khoang lái, Ghế 3-11 lối đi giữa, Hàng cuối 4 ghế 12-15)',
                'icon' => 'fa-van-shuttle',
                'badge' => '16 Chỗ',
                'layout' => [
                    1 => [
                        // Hàng 1
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '1'],
                            ['type' => 'seat', 'code' => '2'],
                        ],
                        // Cửa lên xuống
                        [
                            ['type' => 'aisle', 'label' => 'Cửa lên xuống'],
                            ['type' => 'aisle'],
                            ['type' => 'aisle'],
                            ['type' => 'aisle'],
                        ],
                        // Hàng 2
                        [
                            ['type' => 'seat', 'code' => '3'],
                            ['type' => 'seat', 'code' => '4'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '5'],
                        ],
                        // Hàng 3
                        [
                            ['type' => 'seat', 'code' => '6'],
                            ['type' => 'seat', 'code' => '7'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '8'],
                        ],
                        // Hàng 4
                        [
                            ['type' => 'seat', 'code' => '9'],
                            ['type' => 'seat', 'code' => '10'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '11'],
                        ],
                        // Hàng 5 (Hàng cuối 4 ghế)
                        [
                            ['type' => 'seat', 'code' => '12'],
                            ['type' => 'seat', 'code' => '13'],
                            ['type' => 'seat', 'code' => '14'],
                            ['type' => 'seat', 'code' => '15'],
                        ],
                    ]
                ],
                'seats' => [
                    ['code' => '1', 'floor' => 1, 'row' => 1, 'col' => 3],
                    ['code' => '2', 'floor' => 1, 'row' => 1, 'col' => 4],
                    ['code' => '3', 'floor' => 1, 'row' => 2, 'col' => 1],
                    ['code' => '4', 'floor' => 1, 'row' => 2, 'col' => 2],
                    ['code' => '5', 'floor' => 1, 'row' => 2, 'col' => 4],
                    ['code' => '6', 'floor' => 1, 'row' => 3, 'col' => 1],
                    ['code' => '7', 'floor' => 1, 'row' => 3, 'col' => 2],
                    ['code' => '8', 'floor' => 1, 'row' => 3, 'col' => 4],
                    ['code' => '9', 'floor' => 1, 'row' => 4, 'col' => 1],
                    ['code' => '10', 'floor' => 1, 'row' => 4, 'col' => 2],
                    ['code' => '11', 'floor' => 1, 'row' => 4, 'col' => 4],
                    ['code' => '12', 'floor' => 1, 'row' => 5, 'col' => 1],
                    ['code' => '13', 'floor' => 1, 'row' => 5, 'col' => 2],
                    ['code' => '14', 'floor' => 1, 'row' => 5, 'col' => 3],
                    ['code' => '15', 'floor' => 1, 'row' => 5, 'col' => 4],
                ],
            ],

            'Xe ghế ngồi 29 chỗ' => [
                'name' => 'Xe ghế ngồi 29 chỗ',
                'category' => 'seat',
                'floors' => 1,
                'total_seats' => 28, // 28 ghế khách (1..28) + 1 tài xế = 29 chỗ
                'desc' => '[Tài xế] & [Lối lên xuống] | 7 hàng ghế 2-2: Trái [4-3 .. 28-27] | Phải [2-1 .. 26-25]',
                'icon' => 'fa-couch',
                'badge' => '29 Chỗ',
                'layout' => [
                    1 => [
                        // Đầu xe
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'empty'],
                            ['type' => 'empty'],
                            ['type' => 'aisle', 'label' => 'Lối lên xuống'],
                        ],
                        [['type' => 'seat', 'code' => '4'], ['type' => 'seat', 'code' => '3'], ['type' => 'seat', 'code' => '2'], ['type' => 'seat', 'code' => '1']],
                        [['type' => 'seat', 'code' => '8'], ['type' => 'seat', 'code' => '7'], ['type' => 'seat', 'code' => '6'], ['type' => 'seat', 'code' => '5']],
                        [['type' => 'seat', 'code' => '12'], ['type' => 'seat', 'code' => '11'], ['type' => 'seat', 'code' => '10'], ['type' => 'seat', 'code' => '9']],
                        [['type' => 'seat', 'code' => '16'], ['type' => 'seat', 'code' => '15'], ['type' => 'seat', 'code' => '14'], ['type' => 'seat', 'code' => '13']],
                        [['type' => 'seat', 'code' => '20'], ['type' => 'seat', 'code' => '19'], ['type' => 'seat', 'code' => '18'], ['type' => 'seat', 'code' => '17']],
                        [['type' => 'seat', 'code' => '24'], ['type' => 'seat', 'code' => '23'], ['type' => 'seat', 'code' => '22'], ['type' => 'seat', 'code' => '21']],
                        [['type' => 'seat', 'code' => '28'], ['type' => 'seat', 'code' => '27'], ['type' => 'seat', 'code' => '26'], ['type' => 'seat', 'code' => '25']],
                    ]
                ],
                'seats' => self::generateSeats29(),
            ],

            'Xe ghế ngồi 45 chỗ' => [
                'name' => 'Xe ghế ngồi 45 chỗ',
                'category' => 'seat',
                'floors' => 1,
                'total_seats' => 45,
                'desc' => '1 Tầng, 45 ghế: 10 hàng ghế 2-2 và hàng cuối 5 ghế (1-45)',
                'icon' => 'fa-bus',
                'badge' => '45 Chỗ',
                'layout' => [
                    1 => self::generateLayout45(),
                ],
                'seats' => self::generateSeats45(),
            ],

            'Xe giường nằm 40 chỗ' => [
                'name' => 'Xe giường nằm 40 chỗ',
                'category' => 'sleeper',
                'floors' => 2,
                'total_seats' => 40,
                'desc' => '2 Tầng, 40 giường: Tầng 1 (20 giường lẻ A1..C11), Tầng 2 (20 giường chẵn A2..C12)',
                'icon' => 'fa-bed',
                'badge' => 'Giường Nằm 40 chỗ',
                'layout' => [
                    1 => [
                        [['type' => 'seat', 'code' => 'A1'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B1'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C1']],
                        [['type' => 'seat', 'code' => 'A3'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B3'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C3']],
                        [['type' => 'seat', 'code' => 'A5'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B5'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C5']],
                        [['type' => 'seat', 'code' => 'A7'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B7'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C7']],
                        [['type' => 'seat', 'code' => 'A9'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B9'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C9']],
                        [['type' => 'seat', 'code' => 'A11'], ['type' => 'seat', 'code' => 'A13'], ['type' => 'seat', 'code' => 'B11'], ['type' => 'seat', 'code' => 'C13'], ['type' => 'seat', 'code' => 'C11']],
                    ],
                    2 => [
                        [['type' => 'seat', 'code' => 'A2'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B2'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C2']],
                        [['type' => 'seat', 'code' => 'A4'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B4'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C4']],
                        [['type' => 'seat', 'code' => 'A6'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B6'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C6']],
                        [['type' => 'seat', 'code' => 'A8'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B8'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C8']],
                        [['type' => 'seat', 'code' => 'A10'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'B10'], ['type' => 'empty'], ['type' => 'seat', 'code' => 'C10']],
                        [['type' => 'seat', 'code' => 'A12'], ['type' => 'seat', 'code' => 'A14'], ['type' => 'seat', 'code' => 'B12'], ['type' => 'seat', 'code' => 'C14'], ['type' => 'seat', 'code' => 'C12']],
                    ]
                ],
                'seats' => self::generateSeatsSleeper40(),
            ],

            'Xe limosin 9 chỗ' => [
                'name' => 'Xe limosin 9 chỗ',
                'category' => 'limousine',
                'floors' => 1,
                'total_seats' => 9,
                'desc' => '1 Tầng, 9 ghế: Ghế 1-2 khoang lái, 4 ghế giữa 3-6, băng 3 ghế cuối 7-9',
                'icon' => 'fa-crown',
                'badge' => 'Limousine Dcar',
                'layout' => [
                    1 => [
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'seat', 'code' => '1'],
                            ['type' => 'seat', 'code' => '2'],
                        ],
                        [
                            ['type' => 'aisle', 'label' => 'Lối lên xuống'],
                        ],
                        [
                            ['type' => 'seat', 'code' => '3'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '4'],
                        ],
                        [
                            ['type' => 'seat', 'code' => '5'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '6'],
                        ],
                        [
                            ['type' => 'seat', 'code' => '7'],
                            ['type' => 'seat', 'code' => '8'],
                            ['type' => 'seat', 'code' => '9'],
                        ],
                    ]
                ],
                'seats' => [
                    ['code' => '1', 'floor' => 1, 'row' => 1, 'col' => 3],
                    ['code' => '2', 'floor' => 1, 'row' => 1, 'col' => 4],
                    ['code' => '3', 'floor' => 1, 'row' => 2, 'col' => 1],
                    ['code' => '4', 'floor' => 1, 'row' => 2, 'col' => 4],
                    ['code' => '5', 'floor' => 1, 'row' => 3, 'col' => 1],
                    ['code' => '6', 'floor' => 1, 'row' => 3, 'col' => 4],
                    ['code' => '7', 'floor' => 1, 'row' => 4, 'col' => 1],
                    ['code' => '8', 'floor' => 1, 'row' => 4, 'col' => 2],
                    ['code' => '9', 'floor' => 1, 'row' => 4, 'col' => 4],
                ],
            ],
        ];
    }

    private static function generateSeats29(): array
    {
        $seats = [];
        // Theo đúng sơ đồ hình ảnh xe 29 chỗ:
        // Hàng 1: [ 1 ] [ 2 ]   |   [ 3 ] [ 4 ]
        // Hàng 2: [ 5 ] [ 6 ]   |   [ 7 ] [ 8 ]
        // Hàng 3: [ 9 ] [ 10 ]  |   [ 11 ] [ 12 ]
        // Hàng 4: [ 13 ] [ 14 ] |   [ 15 ] [ 16 ]
        // Hàng 5: [ 17 ] [ 18 ] |   [ 19 ] [ 20 ]
        // Hàng 6: [ 21 ] [ 22 ] |   [ 23 ] [ 24 ]
        // Hàng 7 (Hàng cuối 5 ghế): [ 25 ] [ 26 ] [ 27 ] [ 28 ] [ 29 ]
        $rows = [
            1 => ['4', '3', '2', '1'],
            2 => ['8', '7', '6', '5'],
            3 => ['12', '11', '10', '9'],
            4 => ['16', '15', '14', '13'],
            5 => ['20', '19', '18', '17'],
            6 => ['24', '23', '22', '21'],
            7 => ['28', '27', '26', '25'],
        ];

        foreach ($rows as $r => $codes) {
            foreach ($codes as $cIndex => $code) {
                $seats[] = [
                    'code' => $code,
                    'floor' => 1,
                    'row' => $r,
                    'col' => $cIndex + 1,
                ];
            }
        }

        return $seats;
    }

    private static function generateLayout45(): array
    {
        $rows = [];
        $rows[] = [
            ['type' => 'driver', 'label' => 'Tài xế'],
            ['type' => 'empty'],
            ['type' => 'empty'],
            ['type' => 'aisle', 'label' => 'Cửa trước'],
        ];
        $num = 1;
        // 10 hàng 2-2 = 40 ghế (1..40)
        for ($r = 1; $r <= 10; $r++) {
            $rows[] = [
                ['type' => 'seat', 'code' => (string)$num++],
                ['type' => 'seat', 'code' => (string)$num++],
                ['type' => 'seat', 'code' => (string)$num++],
                ['type' => 'seat', 'code' => (string)$num++],
            ];
        }
        // Hàng cuối 5 ghế (41..45)
        $rows[] = [
            ['type' => 'seat', 'code' => (string)$num++],
            ['type' => 'seat', 'code' => (string)$num++],
            ['type' => 'seat', 'code' => (string)$num++],
            ['type' => 'seat', 'code' => (string)$num++],
            ['type' => 'seat', 'code' => (string)$num++],
        ];
        return $rows;
    }

    private static function generateSeats45(): array
    {
        $seats = [];
        $num = 1;
        for ($r = 1; $r <= 10; $r++) {
            for ($c = 1; $c <= 4; $c++) {
                $seats[] = ['code' => (string)$num++, 'floor' => 1, 'row' => $r, 'col' => $c];
            }
        }
        for ($c = 1; $c <= 5; $c++) {
            $seats[] = ['code' => (string)$num++, 'floor' => 1, 'row' => 11, 'col' => $c];
        }
        return $seats;
    }

    private static function generateSeatsSleeper40(): array
    {
        $seats = [];

        // Tầng 1 (20 giường - số lẻ): 5 hàng 3 dãy (A, B, C) + hàng cuối 5 giường (A11, A13, B11, C13, C11)
        $floor1Rows = [
            [1 => 'A1', 3 => 'B1', 5 => 'C1'],
            [1 => 'A3', 3 => 'B3', 5 => 'C3'],
            [1 => 'A5', 3 => 'B5', 5 => 'C5'],
            [1 => 'A7', 3 => 'B7', 5 => 'C7'],
            [1 => 'A9', 3 => 'B9', 5 => 'C9'],
            [1 => 'A11', 2 => 'A13', 3 => 'B11', 4 => 'C13', 5 => 'C11'],
        ];
        foreach ($floor1Rows as $rowIdx => $cols) {
            foreach ($cols as $colIdx => $code) {
                $seats[] = ['code' => $code, 'floor' => 1, 'row' => $rowIdx + 1, 'col' => $colIdx];
            }
        }

        // Tầng 2 (20 giường - số chẵn): 5 hàng 3 dãy (A, B, C) + hàng cuối 5 giường (A12, A14, B12, C14, C12)
        $floor2Rows = [
            [1 => 'A2', 3 => 'B2', 5 => 'C2'],
            [1 => 'A4', 3 => 'B4', 5 => 'C4'],
            [1 => 'A6', 3 => 'B6', 5 => 'C6'],
            [1 => 'A8', 3 => 'B8', 5 => 'C8'],
            [1 => 'A10', 3 => 'B10', 5 => 'C10'],
            [1 => 'A12', 2 => 'A14', 3 => 'B12', 4 => 'C14', 5 => 'C12'],
        ];
        foreach ($floor2Rows as $rowIdx => $cols) {
            foreach ($cols as $colIdx => $code) {
                $seats[] = ['code' => $code, 'floor' => 2, 'row' => $rowIdx + 1, 'col' => $colIdx];
            }
        }

        return $seats;
    }
}
