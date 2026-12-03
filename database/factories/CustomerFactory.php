<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public const FIRST_NAMES = [
        'Abdul', 'Mohammad', 'Rafiqul', 'Kamrul', 'Shahidul', 'Mizanur', 'Habibur', 'Tanvir', 'Sabbir', 'Imran',
        'Arif', 'Faisal', 'Mahmud', 'Nazmul', 'Rezaul', 'Shafiqul', 'Jahid', 'Asif', 'Rakib', 'Tarek',
        'Nasrin', 'Farhana', 'Sharmin', 'Nusrat', 'Tahmina', 'Ayesha', 'Fatema', 'Sadia', 'Rumana', 'Shirin',
        'Taslima', 'Mahbuba', 'Jannatul', 'Sumaiya', 'Rokeya', 'Afroza', 'Dilruba', 'Lutfun', 'Moushumi', 'Shapla',
    ];

    public const LAST_NAMES = [
        'Hossain', 'Rahman', 'Islam', 'Ahmed', 'Uddin', 'Chowdhury', 'Khan', 'Akter', 'Begum', 'Sarkar',
        'Miah', 'Haque', 'Alam', 'Karim', 'Sheikh', 'Talukder', 'Bhuiyan', 'Mollah', 'Siddique', 'Kabir',
    ];

    public const AREAS = [
        'Mirpur 10', 'Mirpur 2', 'Mirpur 11', 'Pallabi', 'Kafrul', 'Shewrapara', 'Kazipara', 'Agargaon',
        'Mohammadpur', 'Shyamoli', 'Uttara Sector 7', 'Dhanmondi 27', 'Kalyanpur', 'Gabtoli', 'Rupnagar',
    ];

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(self::FIRST_NAMES).' '.fake()->randomElement(self::LAST_NAMES),
            'phone' => self::phone(),
            'alt_phone' => fake()->optional(0.3)->passthrough(self::phone()),
            'address' => 'House '.fake()->numberBetween(1, 120).', Road '.fake()->numberBetween(1, 20).', '.fake()->randomElement(self::AREAS).', Dhaka',
            'nid' => fake()->optional(0.5)->numerify('##########'),
            'notes' => null,
        ];
    }

    /** A unique, valid-format BD mobile number (013–019 operators). */
    public static function phone(): string
    {
        return fake()->unique()->numerify('01'.fake()->randomElement(['3', '4', '5', '6', '7', '8', '9']).'########');
    }
}
