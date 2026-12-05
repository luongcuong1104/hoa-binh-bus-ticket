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
                            ['type' => 'seat', 'code' => 'Ghế 1'],
                            ['type' => 'seat', 'code' => 'Ghế 2'],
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
                            ['type' => 'seat', 'code' => 'Ghế 3'],
                            ['type' => 'seat', 'code' => 'Ghế 4'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => 'Ghế 5'],
                        ],
                        // Hàng 3
                        [
                            ['type' => 'seat', 'code' => 'Ghế 6'],
                            ['type' => 'seat', 'code' => 'Ghế 7'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => 'Ghế 8'],
                        ],
                        // Hàng 4
                        [
                            ['type' => 'seat', 'code' => 'Ghế 9'],
                            ['type' => 'seat', 'code' => 'Ghế 10'],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => 'Ghế 11'],
                        ],
                        // Hàng 5 (Hàng cuối 4 ghế)
                        [
                            ['type' => 'seat', 'code' => 'Ghế 12'],
                            ['type' => 'seat', 'code' => 'Ghế 13'],
                            ['type' => 'seat', 'code' => 'Ghế 14'],
                            ['type' => 'seat', 'code' => 'Ghế 15'],
                        ],
                    ]
                ],
                'seats' => [
                    ['code' => 'Ghế 1', 'floor' => 1, 'row' => 1, 'col' => 3],
                    ['code' => 'Ghế 2', 'floor' => 1, 'row' => 1, 'col' => 4],
                    ['code' => 'Ghế 3', 'floor' => 1, 'row' => 2, 'col' => 1],
                    ['code' => 'Ghế 4', 'floor' => 1, 'row' => 2, 'col' => 2],
                    ['code' => 'Ghế 5', 'floor' => 1, 'row' => 2, 'col' => 4],
                    ['code' => 'Ghế 6', 'floor' => 1, 'row' => 3, 'col' => 1],
                    ['code' => 'Ghế 7', 'floor' => 1, 'row' => 3, 'col' => 2],
                    ['code' => 'Ghế 8', 'floor' => 1, 'row' => 3, 'col' => 4],
                    ['code' => 'Ghế 9', 'floor' => 1, 'row' => 4, 'col' => 1],
                    ['code' => 'Ghế 10', 'floor' => 1, 'row' => 4, 'col' => 2],
                    ['code' => 'Ghế 11', 'floor' => 1, 'row' => 4, 'col' => 4],
                    ['code' => 'Ghế 12', 'floor' => 1, 'row' => 5, 'col' => 1],
                    ['code' => 'Ghế 13', 'floor' => 1, 'row' => 5, 'col' => 2],
                    ['code' => 'Ghế 14', 'floor' => 1, 'row' => 5, 'col' => 3],
                    ['code' => 'Ghế 15', 'floor' => 1, 'row' => 5, 'col' => 4],
                ],
            ],

            'Xe ghế ngồi 29 chỗ' => [
                'name' => 'Xe ghế ngồi 29 chỗ',
                'category' => 'seat',
                'floors' => 1,
                'total_seats' => 29,
                'desc' => '[Tài xế] | Cột Trái [1,5,9,13,17,21] & [2,6,10,14,18,22] | Cột Phải [3,7,11,15,19,23] & [4,8,12,16,20,24] | Hàng cuối 5 ghế [25..29]',
                'icon' => 'fa-couch',
                'badge' => '29 Chỗ',
                'layout' => [
                    1 => [
                        // Đầu xe
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'empty'],
                            ['type' => 'empty'],
                            ['type' => 'aisle', 'label' => 'Cửa lên xuống'],
                        ],
                        // Hàng 1
                        [['type' => 'seat', 'code' => '1'], ['type' => 'seat', 'code' => '2'], ['type' => 'seat', 'code' => '3'], ['type' => 'seat', 'code' => '4']],
                        // Hàng 2
                        [['type' => 'seat', 'code' => '5'], ['type' => 'seat', 'code' => '6'], ['type' => 'seat', 'code' => '7'], ['type' => 'seat', 'code' => '8']],
                        // Hàng 3
                        [['type' => 'seat', 'code' => '9'], ['type' => 'seat', 'code' => '10'], ['type' => 'seat', 'code' => '11'], ['type' => 'seat', 'code' => '12']],
                        // Hàng 4
                        [['type' => 'seat', 'code' => '13'], ['type' => 'seat', 'code' => '14'], ['type' => 'seat', 'code' => '15'], ['type' => 'seat', 'code' => '16']],
                        // Hàng 5
                        [['type' => 'seat', 'code' => '17'], ['type' => 'seat', 'code' => '18'], ['type' => 'seat', 'code' => '19'], ['type' => 'seat', 'code' => '20']],
                        // Hàng 6
                        [['type' => 'seat', 'code' => '21'], ['type' => 'seat', 'code' => '22'], ['type' => 'seat', 'code' => '23'], ['type' => 'seat', 'code' => '24']],
                        // Hàng cuối 5 ghế
                        [['type' => 'seat', 'code' => '25'], ['type' => 'seat', 'code' => '26'], ['type' => 'seat', 'code' => '27'], ['type' => 'seat', 'code' => '28'], ['type' => 'seat', 'code' => '29']],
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

            'Xe giường nằm phổ thông' => [
                'name' => 'Xe giường nằm phổ thông',
                'category' => 'sleeper',
                'floors' => 2,
                'total_seats' => 34,
                'desc' => '2 Tầng, 34 giường + WC: 6 hàng 3 dãy Trái - Giữa - Phải (17 giường/tầng)',
                'icon' => 'fa-bed',
                'badge' => 'Giường Nằm 34 chỗ',
                'layout' => [
                    1 => [
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'empty'],
                            ['type' => 'aisle', 'label' => 'Lối lên xuống'],
                        ],
                        [['type' => 'seat', 'code' => 'A1'], ['type' => 'seat', 'code' => 'A2'], ['type' => 'seat', 'code' => 'A3']],
                        [['type' => 'seat', 'code' => 'A4'], ['type' => 'seat', 'code' => 'A5'], ['type' => 'seat', 'code' => 'A6']],
                        [['type' => 'seat', 'code' => 'A7'], ['type' => 'seat', 'code' => 'A8'], ['type' => 'seat', 'code' => 'A9']],
                        [['type' => 'seat', 'code' => 'A10'], ['type' => 'seat', 'code' => 'A11'], ['type' => 'seat', 'code' => 'A12']],
                        [['type' => 'seat', 'code' => 'A13'], ['type' => 'seat', 'code' => 'A14'], ['type' => 'seat', 'code' => 'A15']],
                        [['type' => 'empty', 'label' => 'WC'], ['type' => 'seat', 'code' => 'A17'], ['type' => 'seat', 'code' => 'A18']],
                    ],
                    2 => [
                        [['type' => 'seat', 'code' => 'B1'], ['type' => 'seat', 'code' => 'B2'], ['type' => 'seat', 'code' => 'B3']],
                        [['type' => 'seat', 'code' => 'B4'], ['type' => 'seat', 'code' => 'B5'], ['type' => 'seat', 'code' => 'B6']],
                        [['type' => 'seat', 'code' => 'B7'], ['type' => 'seat', 'code' => 'B8'], ['type' => 'seat', 'code' => 'B9']],
                        [['type' => 'seat', 'code' => 'B10'], ['type' => 'seat', 'code' => 'B11'], ['type' => 'seat', 'code' => 'B12']],
                        [['type' => 'seat', 'code' => 'B13'], ['type' => 'seat', 'code' => 'B14'], ['type' => 'seat', 'code' => 'B15']],
                        [['type' => 'empty', 'label' => 'WC'], ['type' => 'seat', 'code' => 'B17'], ['type' => 'seat', 'code' => 'B18']],
                    ]
                ],
                'seats' => self::generateSeatsSleeper40(),
            ],

            'Xe giường nằm cabin' => [
                'name' => 'Xe giường nằm cabin',
                'category' => 'cabin',
                'floors' => 2,
                'total_seats' => 22, // Tầng 1: 11 phòng + WC, Tầng 2: 11 phòng (12-22)
                'desc' => '2 Tầng, 22 cabin phòng riêng: Tầng 1 (1-11 + WC), Tầng 2 (12-22)',
                'icon' => 'fa-door-closed',
                'badge' => 'Cabin VIP',
                'layout' => [
                    1 => [
                        [
                            ['type' => 'driver', 'label' => 'Tài xế'],
                            ['type' => 'aisle', 'label' => 'Lối lên xuống'],
                        ],
                        [['type' => 'seat', 'code' => '1'], ['type' => 'seat', 'code' => '2']],
                        [['type' => 'seat', 'code' => '3'], ['type' => 'seat', 'code' => '4']],
                        [['type' => 'seat', 'code' => '5'], ['type' => 'seat', 'code' => '6']],
                        [['type' => 'seat', 'code' => '7'], ['type' => 'seat', 'code' => '8']],
                        [['type' => 'seat', 'code' => '9'], ['type' => 'seat', 'code' => '10']],
                        [['type' => 'seat', 'code' => '11'], ['type' => 'wc', 'label' => 'WC']],
                    ],
                    2 => [
                        [['type' => 'seat', 'code' => '12'], ['type' => 'seat', 'code' => '13']],
                        [['type' => 'seat', 'code' => '14'], ['type' => 'seat', 'code' => '15']],
                        [['type' => 'seat', 'code' => '16'], ['type' => 'seat', 'code' => '17']],
                        [['type' => 'seat', 'code' => '18'], ['type' => 'seat', 'code' => '19']],
                        [['type' => 'seat', 'code' => '20'], ['type' => 'seat', 'code' => '21']],
                        [['type' => 'seat', 'code' => '22'], ['type' => 'empty']],
                    ]
                ],
                'seats' => self::generateSeatsCabin22(),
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
                            ['type' => 'seat', 'code' => '3', 'is_vip' => true],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '4', 'is_vip' => true],
                        ],
                        [
                            ['type' => 'seat', 'code' => '5', 'is_vip' => true],
                            ['type' => 'empty'],
                            ['type' => 'seat', 'code' => '6', 'is_vip' => true],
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
            1 => ['1', '2', '3', '4'],
            2 => ['5', '6', '7', '8'],
            3 => ['9', '10', '11', '12'],
            4 => ['13', '14', '15', '16'],
            5 => ['17', '18', '19', '20'],
            6 => ['21', '22', '23', '24'],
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

        // Hàng cuối 5 ghế
        $lastRow = ['25', '26', '27', '28', '29'];
        foreach ($lastRow as $cIndex => $code) {
            $seats[] = [
                'code' => $code,
                'floor' => 1,
                'row' => 7,
                'col' => $cIndex + 1,
            ];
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
        // Tầng 1 (17 giường: A1 - A15, A17, A18; vị trí A16 là WC)
        $num = 1;
        for ($r = 1; $r <= 5; $r++) {
            for ($c = 1; $c <= 3; $c++) {
                $seats[] = ['code' => 'A' . $num++, 'floor' => 1, 'row' => $r, 'col' => $c];
            }
        }
        $seats[] = ['code' => 'A17', 'floor' => 1, 'row' => 6, 'col' => 2];
        $seats[] = ['code' => 'A18', 'floor' => 1, 'row' => 6, 'col' => 3];

        // Tầng 2 (17 giường: B1 - B15, B17, B18; vị trí B16 là WC)
        $num = 1;
        for ($r = 1; $r <= 5; $r++) {
            for ($c = 1; $c <= 3; $c++) {
                $seats[] = ['code' => 'B' . $num++, 'floor' => 2, 'row' => $r, 'col' => $c];
            }
        }
        $seats[] = ['code' => 'B17', 'floor' => 2, 'row' => 6, 'col' => 2];
        $seats[] = ['code' => 'B18', 'floor' => 2, 'row' => 6, 'col' => 3];

        return $seats;
    }

    private static function generateSeatsCabin22(): array
    {
        $seats = [];
        // Tầng 1: 1 - 11
        for ($i = 1; $i <= 11; $i++) {
            $seats[] = [
                'code' => (string) $i,
                'floor' => 1,
                'row' => (int) ceil($i / 2),
                'col' => ($i % 2 === 1) ? 1 : 2,
            ];
        }
        // Tầng 2: 12 - 22
        for ($i = 12; $i <= 22; $i++) {
            $idx = $i - 11;
            $seats[] = [
                'code' => (string) $i,
                'floor' => 2,
                'row' => (int) ceil($idx / 2),
                'col' => ($idx % 2 === 1) ? 1 : 2,
            ];
        }
        return $seats;
    }
}
