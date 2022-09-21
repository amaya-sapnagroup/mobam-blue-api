<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Module;
use Illuminate\Support\Facades\Hash;
class ModulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       // Module::truncate(); 
	   $modules = [ 
					[ 
					  'name' => 'Integrationsdienst',
					  'webpath' => 'Integration/',
					  'modulepath'=>'/Integration_module',
					  'icon' => 'plus',
					  'order' => 1,
					  'parent_module_id' => 0,
					  'apipath' => '',
					  'status'=> 1
					],
					[ 
					  'name' => 'Fälle',
					  'webpath' => '/Integration/cases/List',
					  'modulepath'=>'/Integration/cases',
					  'icon' => 'university',
					  'order' => 2,
					  'parent_module_id' => 1,
					  'apipath' => 'stammdaten/data/list',
					  'status'=> 1
					],
					[ 
					  'name' => 'Maßnahmen',
					  'webpath' => '/settings/variables/List',
					  'modulepath' => '/settings/variables',
					  'icon' => 'clipboard-list',
					  'order' => 81,
					  'parent_module_id' => 15,
					  'apipath' => 'variable/data/list',
					  'status'=> 1
					],
					[ 
					  'name' => 'Ämter',
					  'webpath' => '/settings/jugendamt/List',
					  'modulepath' => '/settings/jugendamt',
					  'icon' => 'store',
					  'order' => 82,
					  'parent_module_id' => 15,
					  'apipath' => 'jugendamt/data/list',
					  'status'=> 1
					],
					[ 
						'name' => 'Ansprechpartner',
						'webpath' => '/Integration/contactPartner/List',
						'modulepath' => '/Integration/contactPartner',
						'icon' => 'handshake',
						'order' => 3,
						'parent_module_id' => 1,
						'apipath' => 'contactPartner/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Benutzer',
						'webpath' => '/personal/Users/List',
						'modulepath' => '/personal/Users',
						'icon' => 'users',
						'order' => 51,
						'parent_module_id' => 7,
						'apipath' => 'user/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Personal',
						'webpath' => '/personal',
						'modulepath' => '/personal_module',
						'icon' => 'user-shield',
						'order' => 50,
						'parent_module_id' => 0,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Feiertage',
						'webpath' => '/personal/bankHolidays/List',
						'modulepath' => '/personal/bankHolidays',
						'icon' => 'mug-hot',
						'order' => 57,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Urlaubskalender',
						'webpath' => '/personal/userLeavesCalendar/List',
						'modulepath' => '/personal/userLeavesCalendar/List',
						'icon' => 'calendar-check',
						'order' => 52,
						'parent_module_id' => 7,
						'apipath' => 'holiday/data/holEventList',
						'status'=> 1
					],
					[ 
						'name' => 'Feste Mitarbeiter Urlaub',
						'webpath' => '/personal/employeeLeaveRequest/List',
						'modulepath' => '/personal/employeeLeaveRequest',
						'icon' => 'calendar',
						'order' => 53,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Freie Mitarbeiter Urlaub',
						'webpath' => '/personal/freelancerLeaveRequest/List',
						'modulepath' => '/personal/freelancerLeaveRequest',
						'icon' => 'calendar-alt',
						'order' => 54,
						'parent_module_id' => 7,
						'apipath' => 'festemitarbeiterurlaub/data/list?fester=1',
						'status'=> 1
					],
					[ 
						'name' => 'Feste Mitarbeiter Krankentage',
						'webpath' => '/personal/sickLeaveRequest/List',
						'modulepath' => '/personal/sickLeaveRequest',
						'icon' => 'calendar-plus',
						'order' => 55,
						'parent_module_id' => 7,
						'apipath' => 'sickday/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Urlaubsliste',
						'webpath' => '/personal/userLeaveReport/HolidayList',
						'modulepath' => '/personal/userLeaveReport/HolidayList',
						'icon' => 'table',
						'order' => 56,
						'parent_module_id' => 7,
						'apipath' => 'user/data/userDropDownList',
						'status'=> 1
					],
					[ 
						'name' => 'Monate schließen',
						'webpath' => '/Normal/MonthClosed/List',
						'modulepath' => '/Normal/MonthClosed',
						'icon' => 'book',
						'order' => 50,
						'parent_module_id' => 27,
						'apipath' => 'monthclosed/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Einstellungen',
						'webpath' => '/settings',
						'modulepath' => '/settings_module',
						'icon' => 'cog',
						'order' => 80,
						'parent_module_id' => 0,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Rollen',
						'webpath' => '/settings/UserRole/List',
						'modulepath' => '/settings/UserRole',
						'icon' => 'user-cog',
						'order' => 83,
						'parent_module_id' => 15,
						'apipath' => 'userroles/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Rechnungen',
						'webpath' => '/Integration/invoices/generate',
						'modulepath' => '/Integration/invoices/generate',
						'icon' => 'money-bill-alt',
						'order' => 4,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Rechnungen',
						'webpath' => '/Normal/invoices/generate',
						'modulepath' => '/Normal/invoices/generate',
						'icon' => 'money-bill-alt',
						'order' => 28,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Agenda Export',
						'webpath' => '/Integration/exports/AgendaExport',
						'modulepath' => 'Integration/exports/AgendaExport',
						'icon' => 'file-excel',
						'order' => 5,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Agenda Export',
						'webpath' => '/Normal/exports/AgendaExport',
						'modulepath' => '/Normal/exports/AgendaExport',
						'icon' => 'file-excel',
						'order' => 29,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fälle',
						'webpath' => '/Normal/cases/List',
						'modulepath' => '/cases',
						'icon' => 'university',
						'order' => 26,
						'parent_module_id' => 27,
						'apipath' => 'stammdaten/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Ansprechpartner',
						'webpath' => '/Normal/contactPartner/List',
						'modulepath' => '/contactPartner',
						'icon' => 'handshake',
						'order' => 27,
						'parent_module_id' => 27,
						'apipath' => 'contactPartner/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Banking Export',
						'webpath' => '/Normal/exports/BankingExport',
						'modulepath' => '/Normal/exports/BankingExport',
						'icon' => 'file-export',
						'order' => 30,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Dokumente',
						'webpath' => '/cases/Document_Upload',
						'modulepath' => '/Document_Upload',
						'icon' => 'upload',
						'order' => 58,
						'parent_module_id' => 0,
						'apipath' => 'file_uploads/data/uploadList',
						'status'=> 1
					],					
					[ 
						'name' => 'MIS-Exporte',
						'webpath' => '/Normal/exports',
						'modulepath' => '/exports_module',
						'icon' => 'file-export',
						'order' => 31,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'KUG',
						'webpath' => '/kug/List',
						'modulepath' => '/kug',
						'icon' => 'hourglass',
						'order' => 59,
						'parent_module_id' => 0,
						'apipath' => 'kug/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Ambulanter Dienst',
						'webpath' => 'Normal/',
						'modulepath'=>'/Normal_module',
						'icon' => 'star',
						'order' => 25,
						'parent_module_id' => 0,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'MIS-Statistik',
						'webpath' => '/Integration/exports/misIntegrationStatisticsReport',
						'modulepath' => '/misIntegrationStatisticsReport',
						'icon' => 'file-export',
						'order' => 8,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'MIS-Statistik',
						'webpath' => '/exports/misStatisticsReport',
						'modulepath' => '/misStatisticsReport',
						'icon' => 'file-export',
						'order' => 32,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Bewilligungszeitraum',
						'webpath' => '/Normal/exports/ApprovalPeriodReport',
						'modulepath' => '/Normal/exports/ApprovalPeriodReport',
						'icon' => 'file-export',
						'order' => 33,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Bewilligte Kontingente',
						'webpath' => '/Normal/exports/MonthlyHoursReport',
						'modulepath' => '/Normal/exports/MonthlyHoursReport',
						'icon' => 'file-export',
						'order' => 34,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Stunden per Mitarbeiter',
						'webpath' => '/Normal/exports/MonthlyDriveReport',
						'modulepath' => '/Normal/exports/MonthlyDriveReport',
						'icon' => 'file-export',
						'order' => 35,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Verpflegungsmehraufwand',
						'webpath' => '/Normal/exports/MonthlyAllowanceReport',
						'modulepath' => '/Normal/exports/MonthlyAllowanceReport',
						'icon' => 'file-export',
						'order' => 36,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Offene Posten',
						'webpath' => '/Normal/exports/InvoiceUnpaidReport',
						'modulepath' => '/Normal/exports/InvoiceUnpaidReport',
						'icon' => 'file-export',
						'order' => 37,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Liste aller Fälle',
						'webpath' => '/Normal/exports/MonthlyInvoiceReport',
						'modulepath' => '/Normal/exports/MonthlyInvoiceReport',
						'icon' => 'file-export',
						'order' => 38,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Monatsprüfung Rechnungen',
						'webpath' => '/Normal/exports/MonthlyCheckInvReport',
						'modulepath' => '/Normal/exports/MonthlyCheckInvReport',
						'icon' => 'file-export',
						'order' => 39,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Liste Quote Kontingente',
						'webpath' => '/Normal/exports/MonthlyContractReport',
						'modulepath' => '/Normal/exports/MonthlyContractReport',
						'icon' => 'file-export',
						'order' => 40,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallbegleitung / Betreuer',
						'webpath' => '/Normal/exports/CaseDetailsReport',
						'modulepath' => '/Normal/exports/CaseDetailsReport',
						'icon' => 'file-export',
						'order' => 41,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Wirtschaftlicher Bearbeiter',
						'webpath' => '/Normal/exports/CaseAgentDetailsReport',
						'modulepath' => '/Normal/exports/CaseAgentDetailsReport',
						'icon' => 'file-export',
						'order' => 42,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Monatsprufung Stunden',
						'webpath' => '/Normal/exports/MonthlyCheckHoursReport',
						'modulepath' => '/Normal/exports/MonthlyCheckHoursReport',
						'icon' => 'file-export',
						'order' => 43,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'MIS-Exporte',
						'webpath' => '/Integration/exports/',
						'modulepath' => '/int_exports_module',
						'icon' => 'file-export',
						'order' => 7,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Bewilligungszeitraum',
						'webpath' => '/Integration/exports/ApprovalPeriodReport',
						'modulepath' => '/Integration/exports/ApprovalPeriodReport',
						'icon' => 'file-export',
						'order' => 9,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Bewilligte Kontingente',
						'webpath' => '/Integration/exports/MonthlyHoursReport',
						'modulepath' => '/Integration/exports/MonthlyHoursReport',
						'icon' => 'file-export',
						'order' => 10,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Stunden per Mitarbeiter',
						'webpath' => '/Integration/exports/MonthlyDriveReport',
						'modulepath' => '/Integration/exports/MonthlyDriveReport',
						'icon' => 'file-export',
						'order' => 11,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Verpflegungsmehraufwand',
						'webpath' => '/Integration/exports/MonthlyAllowanceReport',
						'modulepath' => '/Integration/exports/MonthlyAllowanceReport',
						'icon' => 'file-export',
						'order' => 12,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Offene Posten',
						'webpath' => '/Integration/exports/InvoiceUnpaidReport',
						'modulepath' => '/Integration/exports/InvoiceUnpaidReport',
						'icon' => 'file-export',
						'order' => 13,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Liste aller Fälle',
						'webpath' => '/Integration/exports/MonthlyInvoiceReport',
						'modulepath' => '/Integration/exports/MonthlyInvoiceReport',
						'icon' => 'file-export',
						'order' => 14,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Monatsprüfung Rechnungen',
						'webpath' => '/Integration/exports/MonthlyCheckInvReport',
						'modulepath' => '/Integration/exports/MonthlyCheckInvReport',
						'icon' => 'file-export',
						'order' => 15,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Liste Quote Kontingente',
						'webpath' => '/Integration/exports/MonthlyContractReport',
						'modulepath' => '/Integration/exports/MonthlyContractReport',
						'icon' => 'file-export',
						'order' => 16,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallbegleitung / Betreuer',
						'webpath' => '/Integration/exports/CaseDetailsReport',
						'modulepath' => '/Integration/exports/CaseDetailsReport',
						'icon' => 'file-export',
						'order' => 17,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Wirtschaftlicher Bearbeiter',
						'webpath' => '/Integration/exports/CaseAgentDetailsReport',
						'modulepath' => '/Integration/exports/CaseAgentDetailsReport',
						'icon' => 'file-export',
						'order' => 18,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Monatsprufung Stunden',
						'webpath' => '/Integration/exports/MonthlyCheckHoursReport',
						'modulepath' => '/Integration/exports/MonthlyCheckHoursReport',
						'icon' => 'file-export',
						'order' => 19,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik Liste',
						'webpath' => '/Integration/exports/CaseStatisticsReport',
						'modulepath' => '/Integration/exports/CaseStatisticsReport',
						'icon' => 'file-export',
						'order' => 20,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik alle Ämter',
						'webpath' => '/Integration/exports/CaseStatisticsOfficesReport',
						'modulepath' => '/Integration/exports/CaseStatisticsOfficesReport',
						'icon' => 'file-export',
						'order' => 21,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik pro Monat',
						'webpath' => '/Integration/exports/CaseStatisticsMonthReport',
						'modulepath' => '/Integration/exports/CaseStatisticsMonthReport',
						'icon' => 'file-export',
						'order' => 22,
						'parent_module_id' => 41,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik Liste',
						'webpath' => '/Normal/exports/CaseStatisticsReport',
						'modulepath' => '/Normal/exports/CaseStatisticsReport',
						'icon' => 'file-export',
						'order' => 44,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik alle Ämter',
						'webpath' => '/Normal/exports/CaseStatisticsOfficesReport',
						'modulepath' => '/Normal/exports/CaseStatisticsOfficesReport',
						'icon' => 'file-export',
						'order' => 45,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Fallstatistik pro Monat',
						'webpath' => '/Normal/exports/CaseStatisticsMonthReport',
						'modulepath' => '/Normal/exports/CaseStatisticsMonthReport',
						'icon' => 'file-export',
						'order' => 46,
						'parent_module_id' => 25,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Teamsitzungen',
						'webpath' => '/freelancers/List',
						'modulepath' => '/freelancers',
						'icon' => 'square',
						'order' => 60,
						'parent_module_id' => 0,
						'apipath' => 'freelancers/data/list',
						'status'=> 1
					],
					[ 
						'name' => 'Zahlungen eingeben',
						'webpath' => '/Normal/PaymentStatus',
						'modulepath' => '/Normal/PaymentStatus',
						'icon' => 'search',
						'order' => 47,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Offen Posten',
						'webpath' => '/Normal/PaymentList',
						'modulepath' => '/Normal/PaymentList',
						'icon' => 'file-export',
						'order' => 48,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Listen',
						'webpath' => '/Normal/ExportList',
						'modulepath' => '/Normal/ExportList',
						'icon' => 'file-export',
						'order' => 49,
						'parent_module_id' => 27,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Zahlungen eingeben',
						'webpath' => '/Integration/PaymentStatus',
						'modulepath' => '/Integration/PaymentStatus',
						'icon' => 'search',
						'order' => 23,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Offen Posten',
						'webpath' => '/Integration/PaymentList',
						'modulepath' => '/Integration/PaymentList',
						'icon' => 'file-export',
						'order' => 24,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Listen',
						'webpath' => '/Integration/ExportList',
						'modulepath' => '/Integration/ExportList',
						'icon' => 'file-export',
						'order' => 25,
						'parent_module_id' => 1,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Htaccess-Passwort ändern',
						'webpath' => '/settings/change_htpassword',
						'modulepath' => '/settings/change_htpassword',
						'icon' => 'user-cog',
						'order' => 84,
						'parent_module_id' => 15,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Passwort ändern',
						'webpath' => '/settings/change_password',
						'modulepath' => '/settings/change_password',
						'icon' => 'user-cog',
						'order' => 85,
						'parent_module_id' => 15,
						'apipath' => '',
						'status'=> 1
					],
					[ 
						'name' => 'Monate schließen',
						'webpath' => '/Integration/MonthClosed/List',
						'modulepath' => '/Integration/MonthClosed',
						'icon' => 'book',
						'order' => 26,
						'parent_module_id' => 1,
						'apipath' => 'monthclosed/data/list',
						'status'=> 1
					],
				];

	  foreach($modules as $module)
	  {
		  Module::create([
		   'name' => $module['name'],
		   'webpath' => $module['webpath'],
		   'module_path' => $module['modulepath'],
		   'module_icon' => $module['icon'],
		   'order_no' => $module['order'],
		   'parent_module_id' => $module['parent_module_id'],
		   'apipath' => $module['apipath'],
		   'status' => $module['status']
		 ]);
	   }
    }
}