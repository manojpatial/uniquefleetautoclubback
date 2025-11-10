<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;



class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            [
                'id' => 1,
                'name' => 'add-user',
                'display_name' => 'Add User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 2,
                'name' => 'update-user',
                'display_name' => 'Update User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 3,
                'name' => 'delete-user',
                'display_name' => 'Delete User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 4,
                'name' => 'user-list',
                'display_name' => 'User List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 5,
                'name' => 'user-detail',
                'display_name' => 'User Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 6,
                'name' => 'activate-user',
                'display_name' => 'Activate User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 7,
                'name' => 'deactivate-user',
                'display_name' => 'Deactivate User',
                'guard_name' => 'sanctum'
            ],
            // // seller user 
            [
                'id' => 8,
                'name' => 'add-seller-user',
                'display_name' => 'Add Seller User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 9,
                'name' => 'update-seller-user',
                'display_name' => 'Update Seller User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 10,
                'name' => 'delete-seller-user',
                'display_name' => 'Delete Seller User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 11,
                'name' => 'seller-user-list',
                'display_name' => 'Seller User List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 12,
                'name' => 'seller-user-detail',
                'display_name' => 'Seller User Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 13,
                'name' => 'activate-seller-user',
                'display_name' => 'Activate Seller User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 14,
                'name' => 'deactivate-seller-user',
                'display_name' => 'Deactivate Seller User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 15,
                'name' => 'seller-referral-history',
                'display_name' => 'Seller Referral History',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 16,
                'name' => 'seller-payout',
                'display_name' => 'Seller Payout',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 17,
                'name' => 'seller-payment-history',
                'display_name' => 'Seller Payment History',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 18,
                'name' => 'seller-wallet',
                'display_name' => 'Seller Wallet',
                'guard_name' => 'sanctum'
            ],

            //  service station 
            [
                'id' => 20,
                'name' => 'add-service-station',
                'display_name' => 'Add Service Station',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 21,
                'name' => 'update-service-station',
                'display_name' => 'Update Service Station',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 22,
                'name' => 'delete-service-station',
                'display_name' => 'Delete Service Station',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 23,
                'name' => 'service-station-list',
                'display_name' => 'Service Station List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 24,
                'name' => 'service-station-detail',
                'display_name' => 'Service Station Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 25,
                'name' => 'activate-service-station',
                'display_name' => 'Activate Service Station',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 26,
                'name' => 'deactivate-service-station',
                'display_name' => 'Deactivate Service Station',
                'guard_name' => 'sanctum'
            ],


            // //  subscription plan 
            [
                'id' => 35,
                'name' => 'add-subscription-plan',
                'display_name' => 'Add Subscription Plan',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 36,
                'name' => 'update-subscription-plan',
                'display_name' => 'Update Subscription Plan',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 37,
                'name' => 'delete-subscription-plan',
                'display_name' => 'Delete Subscription Plan',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 38,
                'name' => 'subscription-plan-list',
                'display_name' => 'Subscription Plan List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 39,
                'name' => 'subscription-plan-detail',
                'display_name' => 'Subscription Plan Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 40,
                'name' => 'activate-subscription-plan',
                'display_name' => 'Activate Subscription Plan',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 41,
                'name' => 'deactivate-subscription-plan',
                'display_name' => 'Deactivate Subscription Plan',
                'guard_name' => 'sanctum'
            ],


            //  member user 

            [
                'id' => 50,
                'name' => 'member-user-list',
                'display_name' => 'Member User List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 51,
                'name' => 'member-user-detail',
                'display_name' => 'Member User Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 52,
                'name' => 'activate-member-user',
                'display_name' => 'Activate Member User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 53,
                'name' => 'deactivate-member-user',
                'display_name' => 'Deactivate Member User',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 54,
                'name' => 'delete-member-user',
                'display_name' => 'Delete Member User',
                'guard_name' => 'sanctum'
            ],

            //  contact Us 

            [
                'id' => 60,
                'name' => 'contact-us-list',
                'display_name' => 'ContactUs List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 61,
                'name' => 'contact-us-detail',
                'display_name' => 'ContactUs Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 62,
                'name' => 'delete-contact-us',
                'display_name' => 'Delete ContactUs',
                'guard_name' => 'sanctum'
            ],

            //  news 
            [
                'id' => 63,
                'name' => 'add-news',
                'display_name' => 'Add News',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 64,
                'name' => 'update-news',
                'display_name' => 'Update News',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 65,
                'name' => 'delete-news',
                'display_name' => 'Delete News',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 66,
                'name' => 'news-list',
                'display_name' => 'News List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 67,
                'name' => 'news-detail',
                'display_name' => 'News Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 68,
                'name' => 'activate-news',
                'display_name' => 'Activate News',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 69,
                'name' => 'deactivate-news',
                'display_name' => 'Deactivate News',
                'guard_name' => 'sanctum'
            ],
                //  states
            [
                'id' => 70,
                'name' => 'add-state',
                'display_name' => 'Add State',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 71,
                'name' => 'update-state',
                'display_name' => 'Update State',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 72,
                'name' => 'delete-state',
                'display_name' => 'Delete State',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 73,
                'name' => 'state-list',
                'display_name' => 'State List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 74,
                'name' => 'state-detail',
                'display_name' => 'State Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 75,
                'name' => 'activate-state',
                'display_name' => 'Activate State',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 76,
                'name' => 'deactivate-state',
                'display_name' => 'Deactivate State',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 77,
                'name' => 'update-member-user',
                'display_name' => 'Update Member User',
                'guard_name' => 'sanctum'
            ],

                 //  Subadmin
            [
                'id' => 78,
                'name' => 'add-subadmin',
                'display_name' => 'Add Subadmin',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 79,
                'name' => 'update-subadmin',
                'display_name' => 'Update Subadmin',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 80,
                'name' => 'delete-subadmin',
                'display_name' => 'Delete Subadmin',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 81,
                'name' => 'subadmin-list',
                'display_name' => 'Subadmin List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 82,
                'name' => 'subadmin-detail',
                'display_name' => 'Subadmin Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 83,
                'name' => 'activate-subadmin',
                'display_name' => 'Activate Subadmin',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 84,
                'name' => 'deactivate-subadmin',
                'display_name' => 'Deactivate Subadmin',
                'guard_name' => 'sanctum'
            ],

            //settings
            [
                'id' => 85,
                'name' => 'add-settings',
                'display_name' => 'Add Settings',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 86,
                'name' => 'settings-detail',
                'display_name' => 'Settings Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 87,
                'name' => 'update-settings',
                'display_name' => 'Update Settings',
                'guard_name' => 'sanctum'
            ],

            //Bank detail
            [
                'id' => 88,
                'name' => 'add-bank-detail',
                'display_name' => 'Add Bank Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 89,
                'name' => 'update-bank-detail',
                'display_name' => 'Update Bank Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 90,
                'name' => 'delete-bank-detail',
                'display_name' => 'Delete Bank Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 91,
                'name' => 'bank-detail-list',
                'display_name' => 'Bank Detail List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 92,
                'name' => 'bank-detail',
                'display_name' => 'Bank Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 93,
                'name' => 'activate-bank-detail',
                'display_name' => 'Activate Bank Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 94,
                'name' => 'deactivate-Bank-detail',
                'display_name' => 'Deactivate Bank Detail',
                'guard_name' => 'sanctum'
            ],


             //About Us
            [
                'id' => 95,
                'name' => 'add-aboutus',
                'display_name' => 'Add About Us',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 96,
                'name' => 'aboutus-detail',
                'display_name' => 'About Us Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 97,
                'name' => 'update-aboutus',
                'display_name' => 'Update About Us',
                'guard_name' => 'sanctum'
            ],



            //Bank testimonial
            [
                'id' => 98,
                'name' => 'add-testimonial',
                'display_name' => 'Add Testimonial',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 99,
                'name' => 'update-testimonial',
                'display_name' => 'Update Testimonial',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 100,
                'name' => 'delete-testimonial',
                'display_name' => 'Delete Testimonial',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 101,
                'name' => 'testimonial-list',
                'display_name' => 'Testimonial List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 102,
                'name' => 'testimonial-detail',
                'display_name' => 'Testimonial Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 103,
                'name' => 'approved-testimonial',
                'display_name' => 'Approved Testimonial',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 104,
                'name' => 'rejected-testimonial',
                'display_name' => 'Rejected Testimonial',
                'guard_name' => 'sanctum'
            ],


              //subscription
            [
                'id' => 105,
                'name' => 'member-list',
                'display_name' => 'Member List',
                'guard_name' => 'sanctum'
            ],
           
            [
                'id' => 106,
                'name' => 'update-subscription',
                'display_name' => 'Update Subscription',
                'guard_name' => 'sanctum'
            ],



             // Withdrawal Requests
            [
                'id' => 107,
                'name' => 'add-withdrawal-requests',
                'display_name' => 'Add Withdrawal Requests',
                'guard_name' => 'sanctum'
            ],
           
            
            [
                'id' => 108,
                'name' => 'withdrawal-requests-list',
                'display_name' => 'Withdrawal Requests List',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 109,
                'name' => 'withdrawal-requests-detail',
                'display_name' => 'Withdrawal Requests Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 110,
                'name' => 'approved-withdrawal-requests',
                'display_name' => 'Approved Withdrawal Requests',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 111,
                'name' => 'rejected-withdrawal-requests',
                'display_name' => 'Rejected Withdrawal Requests',
                'guard_name' => 'sanctum'
            ],

            [
                'id' => 112,
                'name' => 'send-email',
                'display_name' => 'Send Email',
                'guard_name' => 'sanctum'
            ],



             // Pages
            [
                'id' => 113,
                'name' => 'add-page',
                'display_name' => 'Add Page',
                'guard_name' => 'sanctum'
            ],
           
            
            [
                'id' => 114,
                'name' => 'update-page',
                'display_name' => 'Update page',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 115,
                'name' => 'delete-page',
                'display_name' => 'Delete Page',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 116,
                'name' => 'page-detail',
                'display_name' => 'Page Detail',
                'guard_name' => 'sanctum'
            ],
            [
                'id' => 117,
                'name' => 'page-list',
                'display_name' => 'Page List',
                'guard_name' => 'sanctum'
            ],

             [
                'id' => 118,
                'name' => 'change-password',
                'display_name' => 'Change Password',
                'guard_name' => 'sanctum'
            ],

            [
                'id' => 119,
                'name' => 'contact-us-user-list',
                'display_name' => 'Contact Us User List',
                'guard_name' => 'sanctum'
            ],






        ];

        DB::table('permissions')
            ->insertOrIgnore($data);
    }
}
