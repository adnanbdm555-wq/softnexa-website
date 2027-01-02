<?php
/* ============================================================
   SoftNexa Solutions — Daily Autonomous Video & Reels Engine
   Publishes 1 queued short MP4 video (10–20s) per day to ALL 3:
     1) Facebook Page Reels (Meta Video Reels API v21.0)
     2) Instagram Reels (@adnan_promotion via IG Graph API v21.0)
     3) LinkedIn Video Feed (Official LinkedIn Videos + Posts REST API)
   With automatic Gemini AI viral/B2B caption generation & queue auto-loop.

   Hostinger Cron URL (run once daily, e.g. 12:00 PM PKT):
     https://softnexasolution.com/api/cron_auto_reels.php?key=softnexa_reels_2026
   ============================================================ */
require_once __DIR__ . '/config.php';

define('AUTO_REELS_CRON_KEY', 'softnexa_reels_2026');

function init_reels_queue_table() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS social_reels_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            video_url VARCHAR(500) NOT NULL,
            caption TEXT,
            status VARCHAR(30) DEFAULT 'queued',
            fb_video_id VARCHAR(120) DEFAULT '',
            ig_media_id VARCHAR(120) DEFAULT '',
            li_post_id VARCHAR(160) DEFAULT '',
            last_error TEXT,
            posted_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX (status), INDEX (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Auto-migrate existing tables to add li_post_id and li_page_post_id columns if missing
        $colChk = db()->query("SHOW COLUMNS FROM social_reels_queue LIKE 'li_post_id'");
        if (!$colChk || $colChk->rowCount() === 0) {
            db()->exec("ALTER TABLE social_reels_queue ADD COLUMN li_post_id VARCHAR(160) DEFAULT '' AFTER ig_media_id");
        }
        $colChkPg = db()->query("SHOW COLUMNS FROM social_reels_queue LIKE 'li_page_post_id'");
        if (!$colChkPg || $colChkPg->rowCount() === 0) {
            db()->exec("ALTER TABLE social_reels_queue ADD COLUMN li_page_post_id VARCHAR(160) DEFAULT '' AFTER li_post_id");
        }
        $colChkTt = db()->query("SHOW COLUMNS FROM social_reels_queue LIKE 'tt_publish_id'");
        if (!$colChkTt || $colChkTt->rowCount() === 0) {
            db()->exec("ALTER TABLE social_reels_queue ADD COLUMN tt_publish_id VARCHAR(160) DEFAULT '' AFTER li_page_post_id");
        }

        // One-time idempotent queue seed for the 6 Work / Service Voiceover Videos (with exact PDF captions)
        if (setting('seeded_work_6_reels_v1', '') !== '1') {
            $workReels = [
                [
                    'title'   => 'Custom Software – From WhatsApp & Excel to One ERP | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-01-custom-software-voiceover.mp4',
                    'caption' => "🏢 Branches WhatsApp groups aur Excel sheets par chal rahi hain?\n\nSoftNexa aap ke business ke hisaab se custom software banata hai — sab branches ek system mein.\n\n✅ Multi-branch ERP — har branch ka data ek jagah\n✅ Dispatch control — har order ka status live\n✅ Live reports — roz ka hisaab ek click mein\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #CustomSoftware #ERP #SoftwareDevelopment #BusinessAutomation #Laravel #Pakistan #Karachi"
                ],
                [
                    'title'   => 'E-commerce Solutions – COD, Courier & RTO Under Control | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-02-ecommerce-voiceover.mp4',
                    'caption' => "🛍️ COD orders aa rahe hain, lekin parcel wapas bhi utne hi aa rahe hain?\n\nSoftNexa aap ka e-commerce store banata hai jahan COD, courier aur returns sab control mein hon.\n\n✅ Storefront — fast aur aap ke brand jaisa\n✅ COD — orders ka confirmation aur tracking\n✅ Courier API — booking aur tracking automatic\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #Ecommerce #OnlineStore #COD #PakistaniBrands #OnlineBusiness #NextJS #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Mobile Apps for Field Teams – Works Offline | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-03-mobile-apps-voiceover.mp4',
                    'caption' => "📱 Technicians abhi bhi paper job sheets bharte hain aur office tak der se pohnchti hain?\n\nSoftNexa field teams ke liye mobile app banata hai — internet na ho tab bhi chale.\n\n✅ Job sheets — checklist phone par\n✅ Offline mode — net aate hi auto sync\n✅ e-POD — customer ka signature aur job close\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #MobileApp #AppDevelopment #Flutter #FieldService #Android #iOS #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Web Apps – Every Branch, One Record | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-04-web-apps-voiceover.mp4',
                    'caption' => "💻 Har branch ka apna alag database — aur ek hi customer ke chaar records?\n\nSoftNexa web app mein saari branches ka data ek jagah, har customer ka ek record.\n\n✅ Ek record — har customer ki poori history\n✅ Billing — har branch ki billing ek system mein\n✅ Browser se chale — install ki zaroorat nahi\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #WebApp #WebDevelopment #React #SaaS #BusinessSoftware #Pakistan #Karachi"
                ],
                [
                    'title'   => 'AI & Automation – Invoices Read & Posted Automatically | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-05-ai-automation-voiceover.mp4',
                    'caption' => "🧾 Har mahine sainkron supplier invoices haath se type ho rahi hain?\n\nSoftNexa AI automation se invoices khud parhi jati hain aur ERP mein post hoti hain.\n\n✅ OCR — scanned ya PDF invoice se data nikale\n✅ AI agents — check aur match khud kare\n✅ ERP sync — entry seedha aap ke system mein\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #AI #Automation #ArtificialIntelligence #OCR #AIAgents #Accounting #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Data & Dashboards – From Spreadsheets to Live Dashboards | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/work/videos/softnexa-06-data-dashboards-voiceover.mp4',
                    'caption' => "📊 Board meeting se pehle 9 spreadsheets jod kar report banti hai?\n\nSoftNexa aap ka saara data ek pipeline mein laata hai aur live dashboard banata hai.\n\n✅ Data pipeline — har source ka data ek jagah\n✅ Live dashboards — revenue, cost aur margin real-time\n✅ Board reports — ek click mein tayyar\n\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n🌐 softnexasolution.com\n\n#SoftNexa #Dashboards #DataAnalytics #BusinessIntelligence #BI #DataDriven #Pakistan #Karachi"
                ]
            ];
            $chkStmt = db()->prepare("SELECT id FROM social_reels_queue WHERE title = ? OR video_url = ? LIMIT 1");
            $insStmt = db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')");
            foreach ($workReels as $wr) {
                $chkStmt->execute([$wr['title'], $wr['url']]);
                if (!$chkStmt->fetch()) {
                    $insStmt->execute([$wr['title'], $wr['url'], $wr['caption']]);
                }
            }
            set_setting('seeded_work_6_reels_v1', '1');
        }

        // One-time idempotent queue seed for the 5 new Voiceover Videos (5 videos in que)
        if (setting('seeded_que_5_reels_v1', '') !== '1') {
            $que5Reels = [
                [
                    'title'   => 'Custom ERP Software – All Departments in One System | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-custom-erp-voiceover.mp4',
                    'caption' => "🏢 Inventory, accounts, HR aur sales — sab alag-alag spreadsheets mein phanse hue hain?\n\nSoftNexa aap ke business ke liye custom ERP banata hai jahan har department ek hi dashboard par live chalta hai.\n\n✅ Live Inventory & POS billing\n✅ Automated Accounts, P&L & Payroll\n✅ Multi-branch real-time owner dashboard\n\n🚀 Live interactive demo try karein: https://softnexasolution.com/live-demos/software/\n📲 Free 48-hour scope blueprint ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #CustomERP #BusinessSoftware #Automation #Pakistan #Karachi #UAE"
                ],
                [
                    'title'   => 'E-Commerce Showcase – Complete Storefront & Admin Demo | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-ecommerce-showcase-voiceover.mp4',
                    'caption' => "🛒 Sirf social media inbox par orders lena band karein — apna high-converting E-Commerce Brand launch karein!\n\nSoftNexa ka complete E-Commerce Ecosystem aapko deta hai fast storefront + powerful admin panel.\n\n✅ Mobile-first branded storefront & instant checkout\n✅ Automated COD confirmation, courier booking & tracking\n✅ Live revenue analytics, coupons & inventory alerts\n\n🚀 Live E-Commerce demo try karein: https://softnexasolution.com/live-demos/ecommerce/\n📲 WhatsApp: +92 335 5556290\n\n#SoftNexa #Ecommerce #OnlineStore #PakistaniBrands #D2C #COD #Karachi #Pakistan"
                ],
                [
                    'title'   => 'Online Store Launch – Sell 24/7 with COD & Courier Sync | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-online-store-voiceover.mp4',
                    'caption' => "🛍️ Aap ki shop raat ko band ho jati hai, lekin aap ka Online Store 24/7 sales karta hai!\n\nSoftNexa 2–3 hafton mein aap ka complete online store launch karta hai — WhatsApp order alerts aur courier integration ke saath.\n\n✅ Zero commission — 100% aap ka brand aur profit\n✅ JazzCash, EasyPaisa, Cards & COD ready\n✅ WhatsApp AI Assistant jo 24/7 customers ko reply kare\n\n🚀 Live demo dekhein: https://softnexasolution.com/live-demos/ecommerce/\n📲 WhatsApp: +92 335 5556290\n\n#SoftNexa #OnlineStore #EcommercePakistan #WebDevelopment #OnlineBusiness #Karachi"
                ],
                [
                    'title'   => 'School ERP System – Admissions, Fees & WhatsApp Parent Alerts | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-school-erp-voiceover.mp4',
                    'caption' => "🏫 Admission forms, fee registers, attendance aur result cards — sab manual paper work par chal raha hai?\n\nSoftNexa Smart School ERP se poora campus ek digital system par shift karein.\n\n✅ 1-Click Digital Fee Challans & automated WhatsApp reminders\n✅ Daily attendance alerts & parent portal\n✅ Automated exam result cards & multi-campus reporting\n\n🚀 Live School ERP demo try karein: https://softnexasolution.com/live-demos/websites/\n📲 Free live demo ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #SchoolERP #EducationTech #SchoolManagement #EdTech #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Social Media Design & Brand Identity – Scroll-Stopping Creatives | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-social-media-design-voiceover.mp4',
                    'caption' => "🎨 Aap ka brand online scroll karte hue rukwaata hai ya log skip kar dete hain?\n\nSoftNexa Design Studio aap ke business ke liye premium social media creatives, ad banners aur complete brand identity design karta hai.\n\n✅ High-converting Meta & Instagram ad creatives\n✅ Consistent luxury brand guidelines & visual identity\n✅ Reels, motion graphics & campaign-ready designs\n\n🚀 Design Studio demo try karein: https://softnexasolution.com/live-demos/design-studio/\n📲 WhatsApp: +92 335 5556290\n\n#SoftNexa #SocialMediaDesign #BrandIdentity #GraphicDesign #DigitalMarketing #Karachi #Pakistan"
                ]
            ];
            $chkStmt5 = db()->prepare("SELECT id FROM social_reels_queue WHERE title = ? OR video_url = ? LIMIT 1");
            $insStmt5 = db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')");
            foreach ($que5Reels as $qr) {
                $chkStmt5->execute([$qr['title'], $qr['url']]);
                if (!$chkStmt5->fetch()) {
                    $insStmt5->execute([$qr['title'], $qr['url'], $qr['caption']]);
                }
            }
            set_setting('seeded_que_5_reels_v1', '1');
        }

        // One-time idempotent queue seed for the 6 New Video Ads (New video Ads folder)
        if (setting('seeded_new_ads_6_reels_v1', '') !== '1') {
            $newAds6Reels = [
                [
                    'title'   => 'Late Reply = Lost Customer? 24/7 WhatsApp AI Agent | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-late-reply-ai-agent-voiceover.mp4',
                    'caption' => "⏱️ Customer ne message kiya aur aapka reply late ho gaya — woh kisi aur ke paas chala gaya!\n\nAb SoftNexa ka 24/7 WhatsApp AI Agent fauran jawab dega — price, booking aur order confirmation, din ho ya raat.\n\n✅ Instant Roman Urdu & English replies 24/7\n✅ Automatic pricing, appointments & order booking\n✅ Zero missed leads — zyada sales, kam manual effort\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Free demo ke liye abhi WhatsApp karein: +92 335 5556290\n\n#SoftNexa #WhatsAppAI #AIAgent #BusinessAutomation #LeadGeneration #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Cart Bhara Magar Order Nahi Aaya? Fast E-Commerce Store | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-ecommerce-cart-voiceover.mp4',
                    'caption' => "🛒 Cart bhara magar order nahi aaya? Lamba checkout form aur payment ka masla customer ko wapis bhej deta hai!\n\nSoftNexa ke saath apna fast online store shuru karein — product chunein, aasaan payment karein aur parcel raaste mein.\n\n✅ 1-Page ultra-fast checkout (COD, JazzCash, EasyPaisa & Cards)\n✅ Automated courier booking, tracking & WhatsApp alerts\n✅ Abandoned cart recovery se zyada confirmed orders\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Free demo ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #Ecommerce #OnlineStore #PakistaniBrands #D2C #COD #Karachi #Pakistan"
                ],
                [
                    'title'   => 'Leads Roz Aati Hain Magar Follow-Up Reh Jata Hai? | SoftNexa CRM',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-leads-crm-voiceover.mp4',
                    'caption' => "📞 Leads roz aati hain magar sale nahi hoti kyunke follow-up reh jata hai?\n\nSoftNexa CRM batata hai kisko kab call karni hai — naye message se le kar final sale tak sab ek pipeline mein.\n\n✅ Auto lead capture from WhatsApp, Facebook & Website\n✅ Smart follow-up reminders & sales team tracking\n✅ Clear conversion reports — ek bhi lead zaya na ho\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Apna free demo aaj hi book karein: +92 335 5556290\n\n#SoftNexa #CRM #SalesAutomation #LeadManagement #BusinessSoftware #Pakistan #Karachi"
                ],
                [
                    'title'   => 'Register Mein 16, Shelf Par 10 – Stock Ka Hisaab | SoftNexa Inventory',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-stock-ka-hisaab-voiceover.mp4',
                    'caption' => "📦 Register mein 16, shelf par 10 — baqi stock kahan gaya?\n\nAb barcode scan karein aur har piece ka real-time hisaab rakhein. Maal kam ho to alert pehle mil jaye — SoftNexa Inventory System ke saath.\n\n✅ Barcode scan & live stock in/out tracking\n✅ Low-stock alerts aur supplier purchase orders\n✅ Multi-branch & warehouse control ek hi dashboard par\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Free demo ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #InventorySystem #StockManagement #POS #ERP #RetailPakistan #Karachi"
                ],
                [
                    'title'   => 'Slow Website Se Customer Wapis Chala Gaya? Tez Website | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-tez-website-voiceover.mp4',
                    'caption' => "⚡ Website kholne mein der lagi aur customer wapis chala gaya?\n\nAb click kiya aur khul gayi — tez, mobile-ready, SEO-optimized aur direct WhatsApp button ke saath. Apni business website banwayein SoftNexa se.\n\n✅ Lightning-fast loading & 100% mobile-first design\n✅ Direct WhatsApp & lead capture integration\n✅ Google SEO ready — 2 se 3 hafton mein live\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Free quote ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #WebDevelopment #BusinessWebsite #FastWebsite #DigitalPakistan #Karachi"
                ],
                [
                    'title'   => 'Udhaar Kis Se Lena Hai? Digital Khata & POS | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-udhaar-khata-voiceover.mp4',
                    'caption' => "📒 Udhaar kis se lena hai? Parchi gum aur register mein ghalti — roz ka tension khatam karein!\n\nSoftNexa Digital Khata aur POS par har hisaab bilkul saaf — kis ne diya, kis ka baqi hai, sab ek screen par.\n\n✅ Customer & supplier digital khata with instant ledger\n✅ Automated WhatsApp payment reminders & receipts\n✅ Fast POS billing, daily cashbook & profit reports\n\n🚀 Live demos dekhein: https://softnexasolution.com/demos\n📲 Free demo ke liye WhatsApp karein: +92 335 5556290\n\n#SoftNexa #DigitalKhata #UdhaarKhata #POSSystem #AccountingSoftware #Pakistan #Karachi"
                ]
            ];
            $chkStmt6 = db()->prepare("SELECT id FROM social_reels_queue WHERE title = ? OR video_url = ? LIMIT 1");
            $insStmt6 = db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')");
            foreach ($newAds6Reels as $nr) {
                $chkStmt6->execute([$nr['title'], $nr['url']]);
                if (!$chkStmt6->fetch()) {
                    $insStmt6->execute([$nr['title'], $nr['url'], $nr['caption']]);
                }
            }
            set_setting('seeded_new_ads_6_reels_v1', '1');
        }

        // One-time idempotent queue seed for Happy New Year 2027 Celebration Video
        if (setting('seeded_ny2027_reel_v1', '') !== '1') {
            $nyTitle   = 'Happy New Year 2027! ✨ Build & Automate Your Business | SoftNexa';
            $nyUrl     = 'https://softnexasolution.com/assets/reels/videos/softnexa-happy-new-year-2027-10s.mp4';
            $nyCaption = "🎆 Happy New Year 2027 from SoftNexa Solutions! 🎉\n\nNaye saal mein apne business ko manual work se nikaal kar smart software, fast website, E-Commerce aur 24/7 WhatsApp AI Agent par shift karein.\n\nWishing our clients, partners & entrepreneurs across Pakistan, UAE, UK & USA a breakthrough 2027 filled with growth and success! 🚀\n\n🌐 Explore 54 Live Demos: https://softnexasolution.com/demos\n📲 Apna 2027 project shuru karne ke liye WhatsApp karein: +92 335 5556290\n\n#HappyNewYear2027 #NewYear2027 #SoftNexa #SoftNexaSolutions #BusinessGrowth #AIAutomation #Pakistan #Karachi #UAE";
            $chkNy = db()->prepare("SELECT id FROM social_reels_queue WHERE title = ? OR video_url = ? LIMIT 1");
            $chkNy->execute([$nyTitle, $nyUrl]);
            if (!$chkNy->fetch()) {
                db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')")
                    ->execute([$nyTitle, $nyUrl, $nyCaption]);
            }
            set_setting('seeded_ny2027_reel_v1', '1');
        }

        // One-time idempotent queue seed for the 2 High-Ticket Sector Videos (2 videos folder)
        if (setting('seeded_2_videos_sectors_v1', '') !== '1') {
            $twoSectorReels = [
                [
                    'title'   => 'Register & Excel Chhodein – Poora Business Ek Software Mein (4 Sectors) | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-business-software-4-sectors-voiceover.mp4',
                    'caption' => "🏢 Register aur Excel chhodein — poora business ek hi custom software mein chalayein!\n\nSoftNexa Solutions aap ki industry ke mutabiq complete digital system 2–3 hafton mein tayyar karta hai:\n\n✅ Clinics: Appointments, patients aur fees sab ek screen par\n✅ Real Estate: Units booking aur kishton (installments) ka poora hisaab\n✅ Dukaan / Wholesale: Bill, stock aur online orders ek saath\n✅ Travel, Umrah & Visa Agency: Passengers, documents aur payments tracking\n\n🚀 54 Live Demos dekhein: https://softnexasolution.com/demos\n📲 Free live demo ke liye abhi WhatsApp karein: +92 335 5556290\n\n#SoftNexa #CustomSoftware #ClinicSoftware #RealEstateCRM #WholesaleERP #TravelAgencyCRM #Pakistan #Karachi #Dubai"
                ],
                [
                    'title'   => '24/7 WhatsApp AI Agent – Clinics, Real Estate & Traders | SoftNexa',
                    'url'     => 'https://softnexasolution.com/assets/reels/videos/softnexa-clinics-realestate-traders-voiceover.mp4',
                    'caption' => "🤖 Customer ka message aaye, aur aapka AI Agent 24/7 fauran jawab de!\n\nSoftNexa AI Agent har business ko instant replies aur auto-bookings deta hai — din ho ya raat:\n\n✅ Clinic: Patient appointment khud book aur confirm kare\n✅ Real Estate: Har property enquiry ka foran jawab aur site visit booking\n✅ Wholesale / Online Store: Rate, live stock aur order seedha WhatsApp chat mein\n\n🚀 Live demos try karein: https://softnexasolution.com/demos\n📲 Free demo ke liye abhi WhatsApp karein: +92 335 5556290\n\n#SoftNexa #WhatsAppAI #AIAgent #ClinicAutomation #RealEstateAI #EcommercePakistan #BusinessAutomation #Karachi #UAE"
                ]
            ];
            $chk2Sec = db()->prepare("SELECT id FROM social_reels_queue WHERE title = ? OR video_url = ? LIMIT 1");
            $ins2Sec = db()->prepare("INSERT INTO social_reels_queue (title, video_url, caption, status) VALUES (?, ?, ?, 'queued')");
            foreach ($twoSectorReels as $sr) {
                $chk2Sec->execute([$sr['title'], $sr['url']]);
                if (!$chk2Sec->fetch()) {
                    $ins2Sec->execute([$sr['title'], $sr['url'], $sr['caption']]);
                }
            }
            set_setting('seeded_2_videos_sectors_v1', '1');
        }
    } catch (Exception $e) {
        error_log('init_reels_queue_table error: ' . $e->getMessage());
    }
}

function heal_stuck_posted_reels() {
    try {
        db()->exec("UPDATE social_reels_queue SET status = 'posted', posted_at = COALESCE(posted_at, NOW()) WHERE status = 'queued' AND (fb_video_id != '' OR ig_media_id != '' OR li_post_id != '')");
    } catch (Exception $e) {}
}

function call_gemini_social_caption($prompt) {
    $geminiKey = trim((string)setting('gemini_api_key', getenv('GEMINI_API_KEY') ?: ''));
    if ($geminiKey === '') return '';

    // Try at most 2 fast models with 5s timeout so captions never slow down video publishing
    $models = array_slice(array_values(array_unique(array_filter([
        trim((string)setting('gemini_working_model', '')),
        'v1beta/models/gemini-2.5-flash'
    ]))), 0, 2);

    foreach ($models as $ep) {
        $payload = json_encode([
            'contents'         => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
            'generationConfig' => ['temperature' => 0.75, 'maxOutputTokens' => 700]
        ]);
        $ch = curl_init("https://generativelanguage.googleapis.com/{$ep}:generateContent?key=" . urlencode($geminiKey));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json']
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && $res) {
            $j   = json_decode($res, true);
            $txt = trim((string)($j['candidates'][0]['content']['parts'][0]['text'] ?? ''));
            if ($txt !== '') {
                return str_replace('**', '', $txt);
            }
        }
    }
    return '';
}

function generate_reel_viral_caption($title) {
    $prompt = "Write a short, punchy, high-converting Facebook & Instagram Reel caption (max 4-5 lines + 6 relevant hashtags) for SoftNexa Solutions (Karachi, Pakistan — serving Pakistan, UAE, UK & USA).
Topic of this 15-second video Reel: {$title}
Rules:
- Mix natural, modern English + warm Pakistani business appeal.
- Mention our 2-3 weeks fast delivery & free 48-hour scope blueprint.
- Clear Call-to-Action: WhatsApp +92 335 5556290 or explore 54 live demos at https://softnexasolution.com/demos
- Do NOT use markdown ** stars. Plain clean social text with 2-3 emojis only.";

    $ai = call_gemini_social_caption($prompt);
    if ($ai !== '') return $ai;

    return "🚀 {$title} — Built by SoftNexa Solutions!\n\nWant to automate sales, bookings & operations for your business in just 2–3 weeks? Explore our 54 live interactive demos or get a free 48-hour scope blueprint today.\n\n💬 WhatsApp: +92 335 5556290\n🌐 Live Demos: https://softnexasolution.com/demos\n\n#SoftNexa #AIAutomation #WhatsAppBot #WebDevelopment #BusinessGrowth #KarachiTech";
}

function generate_linkedin_video_caption($title) {
    $prompt = "Write a crisp, high-authority LinkedIn video post (4 to 6 short lines + 5 hashtags) for SoftNexa Solutions (custom software, 24/7 AI WhatsApp agents, ERP & e-commerce engineering partner for Pakistan, UAE, UK & USA).
Video topic: {$title}
Rules:
- Start with a sharp 1-line B2B founder/CEO hook.
- Share 2-3 concrete business outcomes (faster lead response, automated bookings/orders, 2-3 week milestone delivery).
- Call-to-Action: Explore 54 live prototypes at https://softnexasolution.com/demos or WhatsApp +92 335 5556290 for a free 48-hour scope blueprint.
- Plain text ONLY (no ** asterisks, no markdown links). Keep emojis minimal and professional (max 2-3).";

    $ai = call_gemini_social_caption($prompt);
    if ($ai !== '') return $ai;

    return "Most businesses lose leads simply because nobody replies within 5 minutes.\n\nHere is a quick look at {$title} — engineered by SoftNexa Solutions to automate customer replies, bookings, and operations 24/7.\n\n✅ Delivered in 2–3 weeks under a fixed-price milestone scope\n✅ Free 48-hour architecture blueprint before you commit\n\nExplore 54 live interactive prototypes: https://softnexasolution.com/demos\nDirect WhatsApp: +92 335 5556290\n\n#SoftNexa #AIAutomation #SoftwareEngineering #B2BGrowth #DigitalTransformation";
}

/**
 * Escapes LinkedIn Little Text Format reserved characters so /rest/posts never truncates commentary,
 * while preserving clean #Hashtags at the end or inline.
 */
function escape_linkedin_little_text($text) {
    $text = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
    // Replace URLs containing /#/demos with clean /demos route so '#' inside URLs never breaks LinkedIn parser
    $text = str_replace('softnexasolution.com/#/demos', 'softnexasolution.com/demos', $text);
    $text = str_replace('softnexasolution.com/#/schedule', 'softnexasolution.com/schedule', $text);

    // Temporarily protect URLs with alphanumeric placeholders (no reserved chars like @)
    $urls = [];
    $text = preg_replace_callback('/https?:\/\/[^\s\)\]\}<>]+/iu', function ($m) use (&$urls) {
        $idx = count($urls);
        $urls[$idx] = $m[0];
        return 'XLIURL' . $idx . 'X';
    }, $text);

    // Temporarily protect valid #Hashtags (e.g. #SoftNexa) with alphanumeric placeholders
    $hashtags = [];
    $text = preg_replace_callback('/(^|\s)(#[A-Za-z][A-Za-z0-9_]{1,49})\b/u', function ($m) use (&$hashtags) {
        $idx = count($hashtags);
        $hashtags[$idx] = $m[2];
        return $m[1] . 'XLIHASH' . $idx . 'X';
    }, $text);

    // Escape LinkedIn Little Text reserved characters: \ | { } @ [ ] ( ) < > # * _ ~
    $text = preg_replace('/([\\\\|\{\}@\[\]\(\)<>#\*_~])/u', '\\\\$1', $text);

    // Restore clean #Hashtags & URLs
    foreach ($hashtags as $idx => $tag) {
        $text = str_replace('XLIHASH' . $idx . 'X', $tag, $text);
    }
    foreach ($urls as $idx => $u) {
        $text = str_replace('XLIURL' . $idx . 'X', $u, $text);
    }
    return mb_substr($text, 0, 2900);
}

function meta_http_request($url, $method = 'GET', $postFields = null, $extraHeaders = [], $timeout = 45) {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        if ($postFields !== null) {
            $opts[CURLOPT_POSTFIELDS] = is_array($postFields) ? http_build_query($postFields) : $postFields;
        }
    }
    if (!empty($extraHeaders)) {
        $opts[CURLOPT_HTTPHEADER] = $extraHeaders;
    }
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'body' => $body, 'json' => json_decode((string)$body, true), 'err' => $err];
}

function linkedin_http_request($url, $method = 'GET', $body = null, $headers = [], $timeout = 60) {
    $respHeaders = [];
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$respHeaders) {
            $len = strlen($headerLine);
            $parts = explode(':', $headerLine, 2);
            if (count($parts) === 2) {
                $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return $len;
        }
    ];
    if ($method === 'POST') {
        $opts[CURLOPT_POST] = true;
        if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;
    } elseif ($method !== 'GET') {
        $opts[CURLOPT_CUSTOMREQUEST] = $method;
        if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;
    }
    if (!empty($headers)) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    curl_setopt_array($ch, $opts);
    $rawBody = curl_exec($ch);
    $code    = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err     = curl_error($ch);
    curl_close($ch);

    return [
        'code'    => $code,
        'body'    => $rawBody,
        'json'    => json_decode((string)$rawBody, true),
        'headers' => $respHeaders,
        'err'     => $err
    ];
}

/**
 * Resolves LinkedIn Author URN (supports Personal Profile auto-detection OR Company Page ID/URN)
 */
function resolve_linkedin_author_urn($accessToken, $targetSetting = '') {
    $target = trim((string)$targetSetting);

    // 1. Explicit full URN (urn:li:organization:12345 or urn:li:person:abcde)
    if (preg_match('/^urn:li:(organization|person):[A-Za-z0-9_-]+$/', $target)) {
        return ['ok' => true, 'urn' => $target, 'label' => $target];
    }

    // 2. Numeric Company Page ID (e.g. 104829102 -> urn:li:organization:104829102)
    if ($target !== '' && strtolower($target) !== 'me' && strtolower($target) !== 'personal' && preg_match('/^\d+$/', $target)) {
        $urn = 'urn:li:organization:' . $target;
        return ['ok' => true, 'urn' => $urn, 'label' => 'Company Page (' . $target . ')'];
    }

    // 3. Auto-detect Personal Profile via OpenID /v2/userinfo (preferred) or legacy /v2/me
    $uRes = linkedin_http_request('https://api.linkedin.com/v2/userinfo', 'GET', null, [
        'Authorization: Bearer ' . $accessToken
    ], 15);
    if ($uRes['code'] === 200 && !empty($uRes['json']['sub'])) {
        $urn  = 'urn:li:person:' . trim((string)$uRes['json']['sub']);
        $name = trim((string)($uRes['json']['name'] ?? 'LinkedIn Member'));
        set_setting('li_resolved_urn', $urn);
        set_setting('li_profile_name', $name);
        return ['ok' => true, 'urn' => $urn, 'label' => $name . ' (' . $urn . ')'];
    }

    $mRes = linkedin_http_request('https://api.linkedin.com/v2/me', 'GET', null, [
        'Authorization: Bearer ' . $accessToken,
        'X-Restli-Protocol-Version: 2.0.0'
    ], 15);
    if ($mRes['code'] === 200 && !empty($mRes['json']['id'])) {
        $urn  = 'urn:li:person:' . trim((string)$mRes['json']['id']);
        $fn   = trim((string)($mRes['json']['localizedFirstName'] ?? ''));
        $ln   = trim((string)($mRes['json']['localizedLastName'] ?? ''));
        $name = trim($fn . ' ' . $ln) ?: 'LinkedIn Member';
        set_setting('li_resolved_urn', $urn);
        set_setting('li_profile_name', $name);
        return ['ok' => true, 'urn' => $urn, 'label' => $name . ' (' . $urn . ')'];
    }

    // Fallback to previously cached URN if token ONLY has w_member_social without openid/profile
    $cachedUrn = trim((string)setting('li_resolved_urn', ''));
    if ($cachedUrn !== '') {
        return ['ok' => true, 'urn' => $cachedUrn, 'label' => $cachedUrn];
    }

    $apiErr = $uRes['json']['message'] ?? $mRes['json']['message'] ?? ('HTTP ' . $uRes['code']);
    return [
        'ok'    => false,
        'error' => 'Cannot auto-detect LinkedIn Profile ID (' . $apiErr . '). Enable "Sign In with LinkedIn using OpenID Connect" + "Share on LinkedIn" in your LinkedIn App, OR enter your numeric Company Page ID / urn:li:person:ID manually.'
    ];
}

function maybe_refresh_linkedin_token() {
    $token        = trim((string)setting('li_access_token', ''));
    $refreshToken = trim((string)setting('li_refresh_token', ''));
    $clientId     = trim((string)setting('li_client_id', ''));
    $clientSecret = trim((string)setting('li_client_secret', ''));
    $expiresAt    = (int)setting('li_token_expires_at', '0');

    if ($refreshToken !== '' && $clientId !== '' && $clientSecret !== '' && $expiresAt > 0 && time() > ($expiresAt - 86400)) {
        $res = linkedin_http_request('https://www.linkedin.com/oauth/v2/accessToken', 'POST', http_build_query([
            'grant_type'    => 'refresh_token',
            'refresh_token' => $refreshToken,
            'client_id'     => $clientId,
            'client_secret' => $clientSecret
        ]), ['Content-Type: application/x-www-form-urlencoded'], 20);

        if ($res['code'] === 200 && !empty($res['json']['access_token'])) {
            $token = trim((string)$res['json']['access_token']);
            set_setting('li_access_token', $token);
            if (!empty($res['json']['expires_in'])) {
                set_setting('li_token_expires_at', (string)(time() + (int)$res['json']['expires_in']));
            }
            if (!empty($res['json']['refresh_token'])) {
                set_setting('li_refresh_token', trim((string)$res['json']['refresh_token']));
            }
        }
    }
    return $token;
}

function find_local_reel_file($videoUrl) {
    $localName = '';
    $queryStr  = (string)(parse_url($videoUrl, PHP_URL_QUERY) ?? '');
    if ($queryStr !== '') {
        parse_str($queryStr, $qParams);
        if (!empty($qParams['f'])) {
            $localName = basename((string)$qParams['f']);
        }
    }
    if ($localName === '') {
        $urlPath = (string)(parse_url($videoUrl, PHP_URL_PATH) ?? '');
        if ($urlPath !== '' && strpos($urlPath, '/uploads/reels/') !== false) {
            $localName = basename($urlPath);
        } elseif ($urlPath !== '' && strpos($urlPath, '/assets/') === 0 && strpos($urlPath, '..') === false) {
            $assetFile = realpath(__DIR__ . '/..' . $urlPath);
            $assetsRoot = realpath(__DIR__ . '/../assets');
            if ($assetFile && $assetsRoot && strpos($assetFile, $assetsRoot) === 0 && is_file($assetFile) && is_readable($assetFile) && filesize($assetFile) > 1024) {
                return $assetFile;
            }
        }
    }
    if ($localName !== '') {
        $candidates = [
            dirname(__DIR__, 2) . '/reels_storage/' . $localName,
            __DIR__ . '/../uploads/reels/' . $localName
        ];
        foreach ($candidates as $localFile) {
            if (is_file($localFile) && is_readable($localFile) && filesize($localFile) > 1024) {
                return $localFile;
            }
        }
    }
    return '';
}

function load_reel_video_bytes($videoUrl) {
    // Fast local read from persistent reels_storage/ (outside public_html) or /uploads/reels/
    $localFile = find_local_reel_file($videoUrl);
    if ($localFile !== '') {
        $bytes = @file_get_contents($localFile);
        if (is_string($bytes) && strlen($bytes) > 1024) {
            return ['ok' => true, 'bytes' => $bytes];
        }
    }

    // Remote download fallback
    $ch = curl_init($videoUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false
    ]);
    $bytes = curl_exec($ch);
    $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err   = curl_error($ch);
    curl_close($ch);

    if ($code >= 200 && $code < 300 && is_string($bytes) && strlen($bytes) > 1024) {
        return ['ok' => true, 'bytes' => $bytes];
    }
    return ['ok' => false, 'error' => "Could not read MP4 video bytes (HTTP {$code} {$err})"];
}

/**
 * Step A: Starts LinkedIn video upload (initialize + PUT chunks + finalize) so LinkedIn transcodes in parallel
 */
function linkedin_start_video_upload($videoUrl) {
    $accessToken = maybe_refresh_linkedin_token();
    if ($accessToken === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'LinkedIn token not configured'];
    }

    $targetCfg = trim((string)setting('li_author_urn', ''));
    $authorRes = resolve_linkedin_author_urn($accessToken, $targetCfg);
    if (empty($authorRes['ok'])) {
        return ['ok' => false, 'error' => 'LI Author: ' . $authorRes['error']];
    }
    $authorUrn = $authorRes['urn'];

    $vidData = load_reel_video_bytes($videoUrl);
    if (empty($vidData['ok'])) {
        return ['ok' => false, 'error' => 'LI File: ' . $vidData['error']];
    }
    $videoBytes = $vidData['bytes'];
    $fileSize   = strlen($videoBytes);

    $cachedVer = trim((string)setting('li_api_version', ''));
    $versions  = array_values(array_unique(array_filter([
        $cachedVer,
        '202604', '202601', '202511', '202509', '202506', '202504'
    ])));

    $activeVersion = '';
    $initVal       = null;
    $lastInitErr   = '';

    foreach ($versions as $ver) {
        $initPayload = json_encode([
            'initializeUploadRequest' => [
                'owner'           => $authorUrn,
                'fileSizeBytes'   => $fileSize,
                'uploadCaptions'  => false,
                'uploadThumbnail' => false
            ]
        ]);
        $initRes = linkedin_http_request('https://api.linkedin.com/rest/videos?action=initializeUpload', 'POST', $initPayload, [
            'Authorization: Bearer ' . $accessToken,
            'Linkedin-Version: ' . $ver,
            'X-Restli-Protocol-Version: 2.0.0',
            'Content-Type: application/json'
        ], 25);

        if ($initRes['code'] >= 200 && $initRes['code'] < 300 && !empty($initRes['json']['value']['video'])) {
            $activeVersion = $ver;
            $initVal       = $initRes['json']['value'];
            if ($ver !== $cachedVer) {
                set_setting('li_api_version', $ver);
            }
            break;
        }

        $msg = (string)($initRes['json']['message'] ?? $initRes['body'] ?? ('HTTP ' . $initRes['code']));
        $lastInitErr = "HTTP {$initRes['code']}: {$msg}";
        if ($initRes['code'] === 426 || stripos($msg, 'version') !== false) {
            if ($ver === $cachedVer && $cachedVer !== '') {
                set_setting('li_api_version', '');
            }
            continue;
        }
        break;
    }

    if (!$initVal || $activeVersion === '') {
        return ['ok' => false, 'error' => 'LI InitUpload: ' . $lastInitErr];
    }

    $videoUrn     = (string)$initVal['video'];
    $uploadToken  = (string)($initVal['uploadToken'] ?? '');
    $instructions = $initVal['uploadInstructions'] ?? [];
    if (empty($instructions) || !is_array($instructions)) {
        return ['ok' => false, 'error' => 'LI InitUpload returned empty uploadInstructions'];
    }

    $uploadedPartIds = [];
    foreach ($instructions as $inst) {
        $upUrl     = (string)($inst['uploadUrl'] ?? '');
        $firstByte = (int)($inst['firstByte'] ?? 0);
        $lastByte  = (int)($inst['lastByte'] ?? ($fileSize - 1));
        $length    = ($lastByte - $firstByte) + 1;
        if ($upUrl === '' || $length <= 0) {
            return ['ok' => false, 'error' => 'LI invalid chunk instruction'];
        }
        $chunk = substr($videoBytes, $firstByte, $length);

        $putRes = linkedin_http_request($upUrl, 'PUT', $chunk, [
            'Content-Type: application/octet-stream'
        ], 90);

        $etag = $putRes['headers']['etag'] ?? '';
        if ($putRes['code'] < 200 || $putRes['code'] >= 300 || $etag === '') {
            return ['ok' => false, 'error' => "LI Chunk PUT failed (HTTP {$putRes['code']})" . ($etag === '' ? ' missing ETag' : '')];
        }
        $uploadedPartIds[] = $etag;
    }
    unset($videoBytes);

    $finPayload = json_encode([
        'finalizeUploadRequest' => [
            'video'           => $videoUrn,
            'uploadToken'     => $uploadToken,
            'uploadedPartIds' => $uploadedPartIds
        ]
    ]);
    $finRes = linkedin_http_request('https://api.linkedin.com/rest/videos?action=finalizeUpload', 'POST', $finPayload, [
        'Authorization: Bearer ' . $accessToken,
        'Linkedin-Version: ' . $activeVersion,
        'X-Restli-Protocol-Version: 2.0.0',
        'Content-Type: application/json'
    ], 25);

    if ($finRes['code'] < 200 || $finRes['code'] >= 300) {
        $fMsg = $finRes['json']['message'] ?? $finRes['body'] ?? ('HTTP ' . $finRes['code']);
        return ['ok' => false, 'error' => 'LI FinalizeUpload: ' . $fMsg];
    }

    return [
        'ok'           => true,
        'access_token' => $accessToken,
        'author_urn'   => $authorUrn,
        'video_urn'    => $videoUrn,
        'version'      => $activeVersion
    ];
}

/**
 * Step B: Polls LinkedIn transcode status until AVAILABLE and publishes via /rest/posts with retry
 */
function linkedin_finish_video_post($liCtx, $title, $commentary) {
    if (empty($liCtx['ok'])) {
        return $liCtx;
    }
    $accessToken   = $liCtx['access_token'];
    $authorUrn     = $liCtx['author_urn'];
    $videoUrn      = $liCtx['video_urn'];
    $activeVersion = $liCtx['version'];

    $isBgCron = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg' || empty($_SERVER['REMOTE_ADDR']));
    $maxPolls = $isBgCron ? 28 : 16;

    $encodedUrn = rawurlencode($videoUrn);
    for ($i = 0; $i < $maxPolls; $i++) {
        $stRes = linkedin_http_request("https://api.linkedin.com/rest/videos/{$encodedUrn}", 'GET', null, [
            'Authorization: Bearer ' . $accessToken,
            'Linkedin-Version: ' . $activeVersion,
            'X-Restli-Protocol-Version: 2.0.0'
        ], 10);
        $vStatus = strtoupper((string)($stRes['json']['status'] ?? ''));
        if ($vStatus === 'AVAILABLE') {
            break;
        }
        if ($vStatus === 'PROCESSING_FAILED') {
            return ['ok' => false, 'error' => 'LI Video Processing Failed on LinkedIn servers'];
        }
        sleep(2);
    }

    $safeCommentary = escape_linkedin_little_text($commentary);
    $cleanTitle     = mb_substr(trim((string)$title) ?: 'SoftNexa Solutions', 0, 180);

    $postPayload = json_encode([
        'author'       => $authorUrn,
        'commentary'   => $safeCommentary,
        'visibility'   => 'PUBLIC',
        'distribution' => [
            'feedDistribution'               => 'MAIN_FEED',
            'targetEntities'                 => [],
            'thirdPartyDistributionChannels' => []
        ],
        'content' => [
            'media' => [
                'id'    => $videoUrn,
                'title' => $cleanTitle
            ]
        ],
        'lifecycleState'            => 'PUBLISHED',
        'isReshareDisabledByAuthor' => false
    ], JSON_UNESCAPED_UNICODE);

    $lastCode = 0;
    $lastMsg  = '';
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $postRes = linkedin_http_request('https://api.linkedin.com/rest/posts', 'POST', $postPayload, [
            'Authorization: Bearer ' . $accessToken,
            'Linkedin-Version: ' . $activeVersion,
            'X-Restli-Protocol-Version: 2.0.0',
            'Content-Type: application/json'
        ], 20);

        if ($postRes['code'] >= 200 && $postRes['code'] < 300) {
            $postUrn = $postRes['headers']['x-restli-id'] ?? ($postRes['json']['id'] ?? $videoUrn);
            return ['ok' => true, 'post_id' => $postUrn, 'video_urn' => $videoUrn];
        }

        $lastCode = (int)$postRes['code'];
        $lastMsg  = (string)($postRes['json']['message'] ?? $postRes['body'] ?? ('HTTP ' . $lastCode));
        if (in_array($lastCode, [400, 422, 429], true) || $lastCode >= 500) {
            if ($attempt < 2) {
                sleep(4);
                continue;
            }
        }
        break;
    }

    return ['ok' => false, 'error' => "LI Post Publish (HTTP {$lastCode}): {$lastMsg}"];
}

/**
 * Publishes an MP4 video to LinkedIn (Personal Profile or Company Page) via Official REST Videos + Posts API
 */
function publish_video_to_linkedin($videoUrl, $title, $commentary) {
    $ctx = linkedin_start_video_upload($videoUrl);
    if (empty($ctx['ok'])) {
        return $ctx;
    }
    return linkedin_finish_video_post($ctx, $title, $commentary);
}

function publish_next_auto_reel($forceManual = false, $specificReelId = 0) {
    @ignore_user_abort(true);
    @set_time_limit(180);
    init_reels_queue_table();
    heal_stuck_posted_reels();

    if (!$forceManual && setting('auto_reels_enabled', '1') !== '1') {
        return ['ok' => false, 'status' => 'paused', 'message' => 'Daily Auto-Reels is currently paused in Admin Settings.'];
    }

    if (!$forceManual) {
        $lastRunTs = strtotime((string)setting('auto_reels_last_run', ''));
        if ($lastRunTs > 0 && (time() - $lastRunTs) < 180) {
            return ['ok' => false, 'status' => 'cooldown', 'message' => 'Skipped duplicate cron trigger within 3 minutes.'];
        }
    }

    $fbPageToken = trim((string)setting('fb_page_token', ''));
    $fbPageIdCfg = trim((string)setting('fb_page_id', 'me'));
    if ($fbPageIdCfg === '') $fbPageIdCfg = 'me';

    $liAccessToken = trim((string)setting('li_access_token', ''));

    if ($fbPageToken === '' && $liAccessToken === '') {
        return [
            'ok'      => false,
            'status'  => 'missing_token',
            'message' => 'Facebook Page Token aur LinkedIn Access Token dono khali hain! Pehle "⚙️ Key & Social Settings" mein kam az kam 1 account connect karein.'
        ];
    }

    // 1. Pick specific reel, or oldest queued Reel; if empty & auto-loop is enabled, recycle oldest posted Reel
    $reel = false;
    $specificReelId = (int)$specificReelId;
    if ($specificReelId > 0) {
        $st = db()->prepare("SELECT * FROM social_reels_queue WHERE id = ? LIMIT 1");
        $st->execute([$specificReelId]);
        $reel = $st->fetch(PDO::FETCH_ASSOC);
    } else {
        $reel = db()->query("SELECT * FROM social_reels_queue WHERE status = 'queued' ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$reel && setting('auto_reels_loop', '0') === '1') {
            $oldestPosted = db()->query("SELECT * FROM social_reels_queue WHERE status = 'posted' ORDER BY posted_at ASC, id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
            if ($oldestPosted) {
                $reel = $oldestPosted;
            }
        }
    }
    if (!$reel) {
        return ['ok' => false, 'status' => 'empty_queue', 'message' => 'Video Queue khali hai! Pehle kam az kam 1 MP4 video (10–20s) upload karein.'];
    }

    // Atomic Claim Before Any External Call: mark 'posted' & update posted_at (preserve existing IDs if recycled until new ones succeed)
    $claimTime = date('Y-m-d H:i:s');
    $isRecycled = (($reel['status'] ?? '') === 'posted');
    if ($isRecycled) {
        db(true)->prepare("UPDATE social_reels_queue SET status = 'posted', last_error = 'Publishing...', posted_at = ? WHERE id = ?")
            ->execute([$claimTime, $reel['id']]);
    } else {
        db(true)->prepare("UPDATE social_reels_queue SET status = 'posted', fb_video_id = '', ig_media_id = '', li_post_id = '', last_error = 'Publishing...', posted_at = ? WHERE id = ?")
            ->execute([$claimTime, $reel['id']]);
    }
    set_setting('auto_reels_last_run', $claimTime);

    // 2. Prepare captions (fast 5s cap; falls back to high-converting built-in copy if Gemini is slow)
    $customCaption = trim((string)($reel['caption'] ?? ''));
    $fbIgCaption   = ($customCaption !== '') ? $customCaption : generate_reel_viral_caption($reel['title']);
    $liCaption     = ($customCaption !== '') ? $customCaption : generate_linkedin_video_caption($reel['title']);
    // Always add a LinkedIn-tagged WhatsApp link so LinkedIn viewers land in our WhatsApp AI Agent
    $liWaLink = 'https://wa.me/923355556290?text=Hi%20SoftNexa%2C%20I%20saw%20your%20LinkedIn%20post';
    if (stripos($liCaption, 'wa.me/') === false) {
        $liCaption = rtrim($liCaption) . "\n\n💬 Chat with our AI consultant on WhatsApp: " . $liWaLink;
    }
    $videoUrl      = trim((string)$reel['video_url']);
    $localVidPath  = find_local_reel_file($videoUrl);

    $fbVideoId    = '';
    $igMediaId    = '';
    $liPostId     = '';
    $errors       = [];
    $igCreationId = '';
    $igBizId      = trim((string)setting('ig_business_id', ''));
    $realPageId   = '';
    $liUploadCtx  = null;

    // 2B. START LINKEDIN VIDEO UPLOAD FIRST so LinkedIn transcodes in parallel while FB & IG run!
    if ($liAccessToken !== '') {
        $liUploadCtx = linkedin_start_video_upload($videoUrl);
        if (empty($liUploadCtx['ok']) && empty($liUploadCtx['skipped'])) {
            $errors[] = $liUploadCtx['error'] ?? 'LinkedIn video upload failed';
            $liUploadCtx = null;
        }
    }

    // 3. RESOLVE FACEBOOK + START INSTAGRAM CONTAINER (so IG transcodes in background while FB & LI finish!)
    if ($fbPageToken !== '') {
        $pageToken = $fbPageToken;
        $accRes = meta_http_request("https://graph.facebook.com/v21.0/me/accounts?fields=id,name,access_token,instagram_business_account{id,username}&access_token=" . urlencode($fbPageToken), 'GET', null, [], 12);
        if (!empty($accRes['json']['data']) && is_array($accRes['json']['data'])) {
            $chosen = $accRes['json']['data'][0];
            foreach ($accRes['json']['data'] as $pg) {
                if ($fbPageIdCfg !== 'me' && ($pg['id'] ?? '') === $fbPageIdCfg) {
                    $chosen = $pg;
                    break;
                }
            }
            $realPageId = $chosen['id'] ?? '';
            if (!empty($chosen['access_token'])) $pageToken = $chosen['access_token'];
            if (!empty($chosen['instagram_business_account']['id'])) $igBizId = $chosen['instagram_business_account']['id'];
        }

        if ($realPageId === '') {
            $meRes = meta_http_request("https://graph.facebook.com/v21.0/" . urlencode($fbPageIdCfg) . "?fields=id,name,instagram_business_account{id,username}&access_token=" . urlencode($fbPageToken), 'GET', null, [], 12);
            $realPageId = $meRes['json']['id'] ?? '';
            if (!empty($meRes['json']['instagram_business_account']['id'])) {
                $igBizId = $meRes['json']['instagram_business_account']['id'];
            }
        }

        if ($realPageId === '') {
            $errors[] = 'FB Token/Page Error: ' . ($accRes['json']['error']['message'] ?? $meRes['json']['error']['message'] ?? 'Cannot resolve Facebook Page');
        } else {
            $fbPageToken = $pageToken;

            // 3A. Start Instagram Reel container NOW (1s) so Meta transcodes it in parallel!
            if ($igBizId !== '') {
                $igCreate = meta_http_request("https://graph.facebook.com/v21.0/{$igBizId}/media", 'POST', [
                    'media_type'    => 'REELS',
                    'video_url'     => $videoUrl,
                    'caption'       => $fbIgCaption,
                    'share_to_feed' => 'true',
                    'access_token'  => $fbPageToken
                ], [], 15);
                $igCreationId = (string)($igCreate['json']['id'] ?? '');
                if ($igCreationId === '') {
                    $errors[] = 'IG Create: ' . ($igCreate['json']['error']['message'] ?? 'Check instagram_content_publish permission');
                }
            } else {
                $errors[] = 'IG Not Linked: Connect Instagram Business Account to your Facebook Page.';
            }

            // 3B. Publish Facebook Page Video directly via CURLFile (fast 3-5s; works for BOTH 1:1 square & 9:16 vertical!)
            if ($localVidPath !== '' && class_exists('CURLFile')) {
                $chFb = curl_init("https://graph-video.facebook.com/v21.0/{$realPageId}/videos");
                curl_setopt_array($chFb, [
                    CURLOPT_POST           => true,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 35,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_POSTFIELDS     => [
                        'source'       => new CURLFile($localVidPath, 'video/mp4', basename($localVidPath)),
                        'description'  => $fbIgCaption,
                        'access_token' => $fbPageToken
                    ]
                ]);
                $fbRaw = curl_exec($chFb);
                curl_close($chFb);
                $fbRes = ['json' => json_decode((string)$fbRaw, true)];
            } else {
                $fbRes = meta_http_request("https://graph.facebook.com/v21.0/{$realPageId}/videos", 'POST', [
                    'file_url'     => $videoUrl,
                    'description'  => $fbIgCaption,
                    'access_token' => $fbPageToken
                ], [], 30);
            }
            if (!empty($fbRes['json']['id'])) {
                $fbVideoId = (string)$fbRes['json']['id'];
                try { db(true)->prepare("UPDATE social_reels_queue SET fb_video_id = ? WHERE id = ?")->execute([$fbVideoId, $reel['id']]); } catch (Exception $e) {}
            } else {
                $errors[] = 'FB Video: ' . ($fbRes['json']['error']['message'] ?? 'Upload failed');
            }
        }
    }

    // 4. FINISH LINKEDIN VIDEO POST (already transcoding since Step 2B!)
    if ($liUploadCtx !== null && !empty($liUploadCtx['ok'])) {
        $liRes = linkedin_finish_video_post($liUploadCtx, $reel['title'], $liCaption);
        if (!empty($liRes['ok'])) {
            $liPostId = (string)$liRes['post_id'];
            try { db(true)->prepare("UPDATE social_reels_queue SET li_post_id = ? WHERE id = ?")->execute([$liPostId, $reel['id']]); } catch (Exception $e) {}
        } elseif (empty($liRes['skipped'])) {
            $errors[] = $liRes['error'] ?? 'LinkedIn video publish failed';
        }
    }

    // 5. FINISH INSTAGRAM REEL PUBLISH (container has already been transcoding during FB + LinkedIn!)
    if ($igCreationId !== '' && $igBizId !== '' && $fbPageToken !== '') {
        $isBgCron   = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg' || empty($_SERVER['REMOTE_ADDR']) || (($_GET['async'] ?? '') === '1'));
        $igMaxPolls = $isBgCron ? 25 : 18;
        $igReady    = false;
        for ($i = 0; $i < $igMaxPolls; $i++) {
            $stRes  = meta_http_request("https://graph.facebook.com/v21.0/{$igCreationId}?fields=status_code&access_token=" . urlencode($fbPageToken), 'GET', null, [], 10);
            $stCode = strtoupper((string)($stRes['json']['status_code'] ?? ''));
            if ($stCode === 'FINISHED') { $igReady = true; break; }
            if ($stCode === 'ERROR' || $stCode === 'EXPIRED') {
                $errors[] = 'IG Processing Status: ' . $stCode;
                break;
            }
            sleep(2);
        }
        if ($igReady) {
            $igPub = meta_http_request("https://graph.facebook.com/v21.0/{$igBizId}/media_publish", 'POST', [
                'creation_id'  => $igCreationId,
                'access_token' => $fbPageToken
            ], [], 15);
            if (!empty($igPub['json']['id'])) {
                $igMediaId = (string)$igPub['json']['id'];
                try { db(true)->prepare("UPDATE social_reels_queue SET ig_media_id = ? WHERE id = ?")->execute([$igMediaId, $reel['id']]); } catch (Exception $e) {}
            } else {
                $errors[] = 'IG Publish: ' . ($igPub['json']['error']['message'] ?? 'Failed');
            }
        } else {
            $errors[] = 'IG Container still processing on Meta servers (retry in 1 min).';
        }
    }

    // 5B. PUBLISH TO TIKTOK (@softnexasolution via Official TikTok Content Posting API v2)
    $ttPublishId = (string)($reel['tt_publish_id'] ?? '');
    if ($ttPublishId === '' && trim((string)setting('tt_access_token', '')) !== '') {
        $ttRes = tiktok_publish_video($reel['video_url'], $fbIgCaption, $reel['title']);
        if (!empty($ttRes['ok'])) {
            $ttPublishId = (string)$ttRes['publish_id'];
            try { db(true)->prepare("UPDATE social_reels_queue SET tt_publish_id = ? WHERE id = ?")->execute([$ttPublishId, $reel['id']]); } catch (Exception $e) {}
        } elseif (empty($ttRes['skipped'])) {
            $errors[] = 'TikTok: ' . ($ttRes['error'] ?? 'Video publish failed');
        }
    }

    // 6. Save final status in database (force fresh MySQL connection!)
    $succeeded = ($fbVideoId !== '' || $igMediaId !== '' || $liPostId !== '' || $ttPublishId !== '');
    $errText   = implode(' | ', $errors);
    $liTargetCfgNow = trim((string)setting('li_author_urn', ''));
    $liPagePostIdNow = ($liPostId !== '' && $liTargetCfgNow !== '' && (preg_match('/^\d+$/', $liTargetCfgNow) || stripos($liTargetCfgNow, 'organization:') !== false))
        ? $liPostId
        : (string)($reel['li_page_post_id'] ?? '');
    db(true)->prepare("UPDATE social_reels_queue SET status = ?, fb_video_id = ?, ig_media_id = ?, li_post_id = ?, li_page_post_id = ?, tt_publish_id = ?, last_error = ? WHERE id = ?")
        ->execute([$succeeded ? 'posted' : 'failed', $fbVideoId, $igMediaId, $liPostId, $liPagePostIdNow, $ttPublishId, $errText, $reel['id']]);

    if ($succeeded) {
        set_setting('auto_reels_last_run', date('Y-m-d H:i:s'));
    }

    $parts = [];
    if ($fbVideoId !== '')   $parts[] = "FB: {$fbVideoId}";
    if ($igMediaId !== '')   $parts[] = "IG: {$igMediaId}";
    if ($liPostId !== '')    $parts[] = "LinkedIn: {$liPostId}";
    if ($ttPublishId !== '') $parts[] = "TikTok: {$ttPublishId}";

    return [
        'ok'            => $succeeded,
        'reel_id'       => $reel['id'],
        'title'         => $reel['title'],
        'fb_video_id'   => $fbVideoId,
        'ig_media_id'   => $igMediaId,
        'li_post_id'    => $liPostId,
        'tt_publish_id' => $ttPublishId,
        'notes'         => $errText,
        'message'       => $succeeded
            ? ('🎉 Video Published! [' . implode(' | ', $parts) . ']' . ($errText ? " (Note: {$errText})" : ''))
            : ('⚠️ Publish Failed: ' . $errText)
    ];
}

/* ============================================================
   OFFICIAL TIKTOK CONTENT POSTING API v2 (@softnexasolution)
   ============================================================ */
function tiktok_http_request($url, $method = 'POST', $body = null, $headers = [], $timeout = 35) {
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER     => $headers
    ];
    if (strtoupper($method) === 'POST') {
        $opts[CURLOPT_POST] = true;
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = is_array($body) ? http_build_query($body) : $body;
        }
    }
    curl_setopt_array($ch, $opts);
    $raw  = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    return ['code' => $code, 'raw' => $raw, 'json' => json_decode((string)$raw, true), 'curl_error' => $err];
}

function tiktok_refresh_access_token() {
    $clientKey    = trim((string)setting('tt_client_key', ''));
    $clientSecret = trim((string)setting('tt_client_secret', ''));
    $refreshTok   = trim((string)setting('tt_refresh_token', ''));
    if ($clientKey === '' || $clientSecret === '' || $refreshTok === '') {
        return ['ok' => false, 'error' => 'Missing TikTok refresh credentials'];
    }
    $res = tiktok_http_request('https://open.tiktokapis.com/v2/oauth/token/', 'POST', [
        'client_key'    => $clientKey,
        'client_secret' => $clientSecret,
        'grant_type'    => 'refresh_token',
        'refresh_token' => $refreshTok
    ], ['Content-Type: application/x-www-form-urlencoded'], 25);

    if (!empty($res['json']['access_token'])) {
        set_setting('tt_access_token', (string)$res['json']['access_token']);
        if (!empty($res['json']['refresh_token'])) {
            set_setting('tt_refresh_token', (string)$res['json']['refresh_token']);
        }
        return ['ok' => true, 'access_token' => (string)$res['json']['access_token']];
    }
    return ['ok' => false, 'error' => (string)($res['json']['error_description'] ?? $res['json']['message'] ?? 'Token refresh failed')];
}

function tiktok_upload_file_chunks($uploadUrl, $videoBytes, $chunkSize, $totalChunks) {
    $videoSize = strlen($videoBytes);
    for ($i = 0; $i < $totalChunks; $i++) {
        $start = $i * $chunkSize;
        $end   = ($i === $totalChunks - 1) ? ($videoSize - 1) : ($start + $chunkSize - 1);
        $chunk = substr($videoBytes, $start, ($end - $start) + 1);
        $len   = strlen($chunk);

        $ch = curl_init($uploadUrl);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'PUT',
            CURLOPT_POSTFIELDS     => $chunk,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: video/mp4',
                'Content-Length: ' . $len,
                "Content-Range: bytes {$start}-{$end}/{$videoSize}"
            ]
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($code < 200 || $code >= 300) {
            return ['ok' => false, 'error' => "TikTok chunk upload failed (HTTP {$code}): " . ($err ?: substr((string)$raw, 0, 200))];
        }
    }
    return ['ok' => true];
}

function tiktok_fetch_user_info($accessToken) {
    $accessToken = trim((string)$accessToken);
    if ($accessToken === '') return ['ok' => false, 'error' => 'Empty token'];
    $res = tiktok_http_request('https://open.tiktokapis.com/v2/user/info/?fields=open_id,display_name,avatar_url', 'GET', null, [
        'Authorization: Bearer ' . $accessToken
    ], 15);
    $u = $res['json']['data']['user'] ?? null;
    if (is_array($u) && (!empty($u['display_name']) || !empty($u['open_id']))) {
        return [
            'ok'           => true,
            'open_id'      => (string)($u['open_id'] ?? ''),
            'display_name' => (string)($u['display_name'] ?? ''),
            'avatar_url'   => (string)($u['avatar_url'] ?? '')
        ];
    }
    return ['ok' => false, 'error' => (string)($res['json']['error']['message'] ?? 'User info fetch failed')];
}

function tiktok_publish_video($videoUrl, $caption, $title = '', $opts = []) {
    $accessToken = trim((string)setting('tt_access_token', ''));
    if ($accessToken === '') {
        return ['ok' => false, 'skipped' => true, 'error' => 'TikTok Access Token not configured'];
    }
    $privacy = trim((string)($opts['privacy_level'] ?? setting('tt_privacy_level', 'PUBLIC_TO_EVERYONE'))) ?: 'PUBLIC_TO_EVERYONE';
    $allowedPriv = ['PUBLIC_TO_EVERYONE', 'MUTUAL_FOLLOW_FRIENDS', 'FOLLOWER_OF_CREATOR', 'SELF_ONLY'];
    if (!in_array($privacy, $allowedPriv, true)) {
        $privacy = 'SELF_ONLY';
    }
    $postMode       = (($opts['post_mode'] ?? 'direct') === 'inbox') ? 'inbox' : 'direct';
    $disableComment = isset($opts['disable_comment']) ? (bool)$opts['disable_comment'] : false;
    $disableDuet    = isset($opts['disable_duet'])    ? (bool)$opts['disable_duet']    : false;
    $disableStitch  = isset($opts['disable_stitch'])  ? (bool)$opts['disable_stitch']  : false;

    $cleanTitle = trim(preg_replace('/\s+/', ' ', (string)($caption !== '' ? $caption : $title)));
    if (mb_strlen($cleanTitle) > 2100) {
        $cleanTitle = mb_substr($cleanTitle, 0, 2097) . '...';
    }

    // Prefer direct FILE_UPLOAD from local server disk (no TikTok URL ownership verification required)
    $videoBytes  = '';
    $chunkSize   = 0;
    $totalChunks = 1;
    $vidData     = load_reel_video_bytes($videoUrl);
    if (!empty($vidData['ok']) && !empty($vidData['bytes'])) {
        $videoBytes = (string)$vidData['bytes'];
        $videoSize  = strlen($videoBytes);
        if ($videoSize <= 64 * 1024 * 1024) {
            $chunkSize   = $videoSize;
            $totalChunks = 1;
        } else {
            $chunkSize   = 10 * 1024 * 1024;
            $totalChunks = max(1, (int)floor($videoSize / $chunkSize));
        }
    }
    $useFileUpload = ($videoBytes !== '');

    $tryPost = function ($token, $mode, $privLevel) use ($videoUrl, $cleanTitle, $useFileUpload, $videoBytes, $chunkSize, $totalChunks, $disableComment, $disableDuet, $disableStitch) {
        $endpoint = ($mode === 'inbox')
            ? 'https://open.tiktokapis.com/v2/post/publish/inbox/video/init/'
            : 'https://open.tiktokapis.com/v2/post/publish/video/init/';
        $sourceInfo = $useFileUpload
            ? [
                'source'            => 'FILE_UPLOAD',
                'video_size'        => strlen($videoBytes),
                'chunk_size'        => $chunkSize,
                'total_chunk_count' => $totalChunks
            ]
            : [
                'source'    => 'PULL_FROM_URL',
                'video_url' => $videoUrl
            ];
        $payload = ($mode === 'inbox')
            ? ['source_info' => $sourceInfo]
            : [
                'post_info' => [
                    'title'                    => $cleanTitle,
                    'privacy_level'            => $privLevel,
                    'disable_duet'             => $disableDuet,
                    'disable_comment'          => $disableComment,
                    'disable_stitch'           => $disableStitch,
                    'video_cover_timestamp_ms' => 1000
                ],
                'source_info' => $sourceInfo
            ];
        return tiktok_http_request($endpoint, 'POST', json_encode($payload), [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json; charset=UTF-8'
        ], 40);
    };

    $finalizeInit = function ($res, $modeLabel) use ($useFileUpload, $videoBytes, $chunkSize, $totalChunks) {
        $pid       = (string)($res['json']['data']['publish_id'] ?? '');
        $uploadUrl = (string)($res['json']['data']['upload_url'] ?? '');
        if ($pid === '') return null;
        if ($useFileUpload) {
            if ($uploadUrl === '') {
                return ['ok' => false, 'error' => 'TikTok init did not return upload_url'];
            }
            $up = tiktok_upload_file_chunks($uploadUrl, $videoBytes, $chunkSize, $totalChunks);
            if (empty($up['ok'])) {
                return $up;
            }
        }
        return ['ok' => true, 'publish_id' => $pid, 'mode' => $modeLabel . ($useFileUpload ? '/FILE_UPLOAD' : '/PULL_FROM_URL')];
    };

    $res = $tryPost($accessToken, $postMode, $privacy);
    // Auto-refresh expired token once if refresh_token is saved
    $errCode = (string)($res['json']['error']['code'] ?? '');
    if ($res['code'] === 401 || $errCode === 'access_token_invalid') {
        $ref = tiktok_refresh_access_token();
        if (!empty($ref['ok'])) {
            $accessToken = $ref['access_token'];
            $res = $tryPost($accessToken, $postMode, $privacy);
            $errCode = (string)($res['json']['error']['code'] ?? '');
        }
    }
    // If TikTok app is unaudited (sandbox/dev mode), gracefully fall back to SELF_ONLY or Creator Inbox Draft
    if (empty($res['json']['data']['publish_id']) && ($errCode === 'unaudited_client_can_only_post_to_private_accounts' || $errCode === 'scope_not_authorized')) {
        if ($postMode === 'direct') {
            $res2 = $tryPost($accessToken, 'direct', 'SELF_ONLY');
            $fin2 = $finalizeInit($res2, 'SELF_ONLY');
            if ($fin2 !== null) return $fin2;
        }
        $res3 = $tryPost($accessToken, 'inbox', 'SELF_ONLY');
        $fin3 = $finalizeInit($res3, 'inbox_draft');
        if ($fin3 !== null) return $fin3;
    }

    $fin = $finalizeInit($res, ($postMode === 'inbox') ? 'inbox_draft' : $privacy);
    if ($fin !== null) return $fin;

    $errMsg = (string)($res['json']['error']['message'] ?? $res['json']['error']['code'] ?? $res['curl_error'] ?? ('HTTP ' . $res['code']));
    return ['ok' => false, 'error' => $errMsg];
}

function publish_reel_tiktok_only($reelId, $opts = []) {
    @ignore_user_abort(true);
    @set_time_limit(120);
    init_reels_queue_table();
    $st = db()->prepare("SELECT * FROM social_reels_queue WHERE id = ? LIMIT 1");
    $st->execute([(int)$reelId]);
    $reel = $st->fetch(PDO::FETCH_ASSOC);
    if (!$reel) return ['ok' => false, 'message' => 'Reel not found in queue.'];

    $customCap = isset($opts['caption']) ? trim((string)$opts['caption']) : '';
    $caption   = $customCap !== '' ? $customCap : (trim((string)$reel['caption']) ?: (string)$reel['title']);
    $ttRes     = tiktok_publish_video($reel['video_url'], $caption, $reel['title'], $opts);
    if (!empty($ttRes['ok'])) {
        $pid = (string)$ttRes['publish_id'];
        db(true)->prepare("UPDATE social_reels_queue SET tt_publish_id = ?, last_error = '' WHERE id = ?")->execute([$pid, $reel['id']]);
        $modeNote = !empty($ttRes['mode']) ? (' (' . $ttRes['mode'] . ')') : '';
        return ['ok' => true, 'publish_id' => $pid, 'message' => "🎵 Published to TikTok (@softnexasolution)! Publish ID: {$pid}{$modeNote}"];
    }
    $err = (string)($ttRes['error'] ?? 'TikTok publish failed');
    db(true)->prepare("UPDATE social_reels_queue SET last_error = ? WHERE id = ?")->execute(['TikTok: ' . $err, $reel['id']]);
    return ['ok' => false, 'message' => '⚠️ TikTok Publish Failed: ' . $err];
}

/**
 * Retries LinkedIn video publish ONLY for a row that already posted to FB/IG without duplicating FB/IG
 */
function publish_reel_linkedin_only($reelId) {
    @ignore_user_abort(true);
    @set_time_limit(180);
    init_reels_queue_table();

    $reelId = (int)$reelId;
    if ($reelId <= 0) {
        return ['ok' => false, 'message' => 'Invalid Reel ID'];
    }
    $st = db()->prepare("SELECT * FROM social_reels_queue WHERE id = ? LIMIT 1");
    $st->execute([$reelId]);
    $reel = $st->fetch(PDO::FETCH_ASSOC);
    if (!$reel) {
        return ['ok' => false, 'message' => 'Video not found in queue'];
    }

    $customCaption = trim((string)($reel['caption'] ?? ''));
    $liCaption     = ($customCaption !== '') ? $customCaption : generate_linkedin_video_caption($reel['title']);
    $liWaLink      = 'https://wa.me/923355556290?text=Hi%20SoftNexa%2C%20I%20saw%20your%20LinkedIn%20post';
    if (stripos($liCaption, 'wa.me/') === false) {
        $liCaption = rtrim($liCaption) . "\n\n💬 Chat with our AI consultant on WhatsApp: " . $liWaLink;
    }

    $liRes = publish_video_to_linkedin(trim((string)$reel['video_url']), $reel['title'], $liCaption);
    if (!empty($liRes['ok'])) {
        $liPostId = (string)$liRes['post_id'];
        // Clean prior LI error segment from last_error while keeping any non-LI note
        $oldErrs = array_filter(array_map('trim', explode('|', (string)($reel['last_error'] ?? ''))), function ($seg) {
            return $seg !== '' && stripos($seg, 'LI ') !== 0 && stripos($seg, 'LinkedIn') !== 0;
        });
        $cleanErr = implode(' | ', $oldErrs);
        $targetCfg = trim((string)setting('li_author_urn', ''));
        $isCompanyPage = ($targetCfg !== '' && (preg_match('/^\d+$/', $targetCfg) || stripos($targetCfg, 'organization:') !== false));
        if ($isCompanyPage) {
            db(true)->prepare("UPDATE social_reels_queue SET status = 'posted', li_post_id = ?, li_page_post_id = ?, last_error = ?, posted_at = COALESCE(posted_at, NOW()) WHERE id = ?")
                ->execute([$liPostId, $liPostId, $cleanErr, $reelId]);
            return ['ok' => true, 'post_id' => $liPostId, 'message' => "🏢 LinkedIn Company Page Video Published! ({$reel['title']}) ID: {$liPostId}"];
        }
        db(true)->prepare("UPDATE social_reels_queue SET status = 'posted', li_post_id = ?, last_error = ?, posted_at = COALESCE(posted_at, NOW()) WHERE id = ?")
            ->execute([$liPostId, $cleanErr, $reelId]);
        return ['ok' => true, 'post_id' => $liPostId, 'message' => "💼 LinkedIn Video Published! ID: {$liPostId}"];
    }

    $err = (string)($liRes['error'] ?? 'LinkedIn video publish failed');
    db(true)->prepare("UPDATE social_reels_queue SET last_error = ? WHERE id = ?")->execute([$err, $reelId]);
    return ['ok' => false, 'message' => '⚠️ LinkedIn Retry Failed: ' . $err];
}

/**
 * Publishes the oldest already-posted video (FB/IG done) to LinkedIn Company Page ONLY (no FB/IG duplicate)
 */
function publish_next_linkedin_page_backfill() {
    init_reels_queue_table();
    $targetCfg = trim((string)setting('li_author_urn', ''));
    $isCompanyPage = ($targetCfg !== '' && (preg_match('/^\d+$/', $targetCfg) || stripos($targetCfg, 'organization:') !== false));
    if (!$isCompanyPage) {
        return ['ok' => false, 'message' => '⚠️ Pehle Key & Social Settings mein SoftNexa LinkedIn Company Page ID save karein.'];
    }
    $row = db()->query("SELECT id, title FROM social_reels_queue WHERE status = 'posted' AND (li_page_post_id IS NULL OR li_page_post_id = '') ORDER BY id ASC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => true, 'done' => true, 'message' => '✅ Saari purani videos SoftNexa LinkedIn Company Page par post ho chuki hain!'];
    }
    return publish_reel_linkedin_only((int)$row['id']);
}

/**
 * Retries Instagram Reel publish ONLY for a row that already posted to FB/LI without duplicating FB/LI
 */
function publish_reel_ig_only($reelId) {
    @ignore_user_abort(true);
    @set_time_limit(180);
    init_reels_queue_table();

    $reelId = (int)$reelId;
    if ($reelId <= 0) {
        return ['ok' => false, 'message' => 'Invalid Reel ID'];
    }
    $st = db()->prepare("SELECT * FROM social_reels_queue WHERE id = ? LIMIT 1");
    $st->execute([$reelId]);
    $reel = $st->fetch(PDO::FETCH_ASSOC);
    if (!$reel) {
        return ['ok' => false, 'message' => 'Video not found in queue'];
    }

    $fbPageToken = trim((string)setting('fb_page_token', ''));
    $fbPageIdCfg = trim((string)setting('fb_page_id', 'me'));
    if ($fbPageIdCfg === '') $fbPageIdCfg = 'me';
    $igBizId = trim((string)setting('ig_business_id', ''));

    if ($fbPageToken === '') {
        return ['ok' => false, 'message' => 'Facebook/Instagram Page Token missing in settings.'];
    }

    $pageToken = $fbPageToken;
    $accRes = meta_http_request("https://graph.facebook.com/v21.0/me/accounts?fields=id,name,access_token,instagram_business_account{id,username}&access_token=" . urlencode($fbPageToken), 'GET', null, [], 12);
    if (!empty($accRes['json']['data']) && is_array($accRes['json']['data'])) {
        $chosen = $accRes['json']['data'][0];
        foreach ($accRes['json']['data'] as $pg) {
            if ($fbPageIdCfg !== 'me' && ($pg['id'] ?? '') === $fbPageIdCfg) {
                $chosen = $pg;
                break;
            }
        }
        if (!empty($chosen['access_token'])) $pageToken = $chosen['access_token'];
        if (!empty($chosen['instagram_business_account']['id'])) $igBizId = $chosen['instagram_business_account']['id'];
    }
    if ($igBizId === '') {
        $meRes = meta_http_request("https://graph.facebook.com/v21.0/" . urlencode($fbPageIdCfg) . "?fields=id,name,instagram_business_account{id,username}&access_token=" . urlencode($fbPageToken), 'GET', null, [], 12);
        if (!empty($meRes['json']['instagram_business_account']['id'])) {
            $igBizId = $meRes['json']['instagram_business_account']['id'];
        }
    }
    if ($igBizId === '') {
        return ['ok' => false, 'message' => 'Instagram Business Account not linked to Facebook Page.'];
    }

    $customCaption = trim((string)($reel['caption'] ?? ''));
    $fbIgCaption   = ($customCaption !== '') ? $customCaption : generate_reel_viral_caption($reel['title']);
    $videoUrl      = trim((string)$reel['video_url']);

    $igCreate = meta_http_request("https://graph.facebook.com/v21.0/{$igBizId}/media", 'POST', [
        'media_type'    => 'REELS',
        'video_url'     => $videoUrl,
        'caption'       => $fbIgCaption,
        'share_to_feed' => 'true',
        'access_token'  => $pageToken
    ], [], 15);
    $igCreationId = (string)($igCreate['json']['id'] ?? '');
    if ($igCreationId === '') {
        $err = 'IG Create: ' . ($igCreate['json']['error']['message'] ?? 'Check instagram_content_publish permission');
        db(true)->prepare("UPDATE social_reels_queue SET last_error = ? WHERE id = ?")->execute([$err, $reelId]);
        return ['ok' => false, 'message' => '⚠️ ' . $err];
    }

    $igReady = false;
    $igErr   = '';
    for ($i = 0; $i < 22; $i++) {
        $stRes  = meta_http_request("https://graph.facebook.com/v21.0/{$igCreationId}?fields=status_code&access_token=" . urlencode($pageToken), 'GET', null, [], 10);
        $stCode = strtoupper((string)($stRes['json']['status_code'] ?? ''));
        if ($stCode === 'FINISHED') { $igReady = true; break; }
        if ($stCode === 'ERROR' || $stCode === 'EXPIRED') {
            $igErr = 'IG Processing Status: ' . $stCode;
            break;
        }
        sleep(2);
    }

    if (!$igReady) {
        $err = $igErr ?: 'IG Container still processing on Meta servers (retry in 1 min).';
        db(true)->prepare("UPDATE social_reels_queue SET last_error = ? WHERE id = ?")->execute([$err, $reelId]);
        return ['ok' => false, 'message' => '⚠️ ' . $err];
    }

    $igPub = meta_http_request("https://graph.facebook.com/v21.0/{$igBizId}/media_publish", 'POST', [
        'creation_id'  => $igCreationId,
        'access_token' => $pageToken
    ], [], 15);
    if (!empty($igPub['json']['id'])) {
        $igMediaId = (string)$igPub['json']['id'];
        $oldErrs = array_filter(array_map('trim', explode('|', (string)($reel['last_error'] ?? ''))), function ($seg) {
            return $seg !== '' && stripos($seg, 'IG ') !== 0 && stripos($seg, 'Instagram') !== 0;
        });
        $cleanErr = implode(' | ', $oldErrs);
        db(true)->prepare("UPDATE social_reels_queue SET status = 'posted', ig_media_id = ?, last_error = ?, posted_at = COALESCE(posted_at, NOW()) WHERE id = ?")
            ->execute([$igMediaId, $cleanErr, $reelId]);
        return ['ok' => true, 'ig_media_id' => $igMediaId, 'message' => "📸 Instagram Reel Published! ID: {$igMediaId}"];
    }

    $err = 'IG Publish: ' . ($igPub['json']['error']['message'] ?? 'Failed');
    db(true)->prepare("UPDATE social_reels_queue SET last_error = ? WHERE id = ?")->execute([$err, $reelId]);
    return ['ok' => false, 'message' => '⚠️ ' . $err];
}

/**
 * Built-in Daily 2-Slot PKT Auto-Scheduler (Default: 12:00 & 18:00 PKT).
 * Returns the latest due slot key (e.g. '2026-12-07_12:00') or '' if nothing is due.
 */
function get_auto_reels_due_slot() {
    if (setting('auto_reels_enabled', '1') !== '1') return '';

    $slot1 = trim((string)setting('auto_reels_slot1', '12:00'));
    $slot2 = trim((string)setting('auto_reels_slot2', '18:00'));
    $slots = [];
    foreach ([$slot1, $slot2] as $sl) {
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $sl)) {
            $slots[] = $sl;
        }
    }
    if (empty($slots)) return '';
    sort($slots);

    $today   = date('Y-m-d');
    $nowHm   = date('H:i');
    $ranJson = (string)setting('auto_reels_ran_slots', '[]');
    $ran     = json_decode($ranJson, true);
    if (!is_array($ran)) $ran = [];

    // Spacing guard: avoid firing two auto slots within 2 hours of each other
    $lastAutoTs = (int)setting('auto_reels_last_slot_ts', '0');
    if ($lastAutoTs > 0 && (time() - $lastAutoTs) < 7200) {
        return '';
    }

    // Pick the latest due slot for today that hasn't run yet
    $due = '';
    foreach ($slots as $sl) {
        if ($nowHm >= $sl) {
            $key = $today . '_' . $sl;
            if (!in_array($key, $ran, true)) {
                $due = $key;
            }
        }
    }
    return $due;
}

function mark_auto_reels_slot_done($slotKey) {
    $slotKey = trim((string)$slotKey);
    if ($slotKey === '') return;
    $ranJson = (string)setting('auto_reels_ran_slots', '[]');
    $ran     = json_decode($ranJson, true);
    if (!is_array($ran)) $ran = [];
    if (!in_array($slotKey, $ran, true)) {
        $ran[] = $slotKey;
    }
    // Keep only the last 14 slot markers
    if (count($ran) > 14) {
        $ran = array_slice($ran, -14);
    }
    set_setting('auto_reels_ran_slots', json_encode(array_values($ran)));
    set_setting('auto_reels_last_slot_ts', (string)time());
}

/**
 * Zero-Latency Background Server Self-Trigger:
 * Called from api/track.php & api/whatsapp_webhook.php so scheduled 12:00 PM & 6:00 PM posts
 * fire automatically on the cloud server even if desktop PC is OFF and Hostinger Cron wasn't set.
 */
function maybe_trigger_due_auto_reel_async() {
    $dueSlot = get_auto_reels_due_slot();
    if ($dueSlot === '') return false;

    $lockTs = (int)setting('auto_reels_async_lock', '0');
    if ($lockTs > 0 && (time() - $lockTs) < 180) {
        return false;
    }
    set_setting('auto_reels_async_lock', (string)time());

    // Preferred on Hostinger Linux: spawn a true detached PHP CLI process (immune to LiteSpeed/Nginx HTTP timeouts!)
    if (PHP_OS_FAMILY !== 'Windows' && function_exists('exec')) {
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (!in_array('exec', $disabled, true)) {
            $scriptPath = __FILE__;
            $phpBin = 'php';
            foreach (['/usr/bin/php', '/usr/local/bin/php', PHP_BINARY] as $cand) {
                if ($cand && stripos($cand, 'fpm') === false && stripos($cand, 'litespeed') === false && @is_executable($cand)) {
                    $phpBin = $cand;
                    break;
                }
            }
            $cmd = escapeshellcmd($phpBin) . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg('slot=' . $dueSlot) . ' >/dev/null 2>&1 &';
            @exec($cmd);
            return true;
        }
    }

    $host = (string)($_SERVER['HTTP_HOST'] ?? 'softnexasolution.com');
    $host = preg_replace('/[^a-zA-Z0-9.\-]/', '', explode(':', $host)[0]);
    if ($host === '' || $host === 'localhost') $host = 'softnexasolution.com';
    $path = '/api/cron_auto_reels.php?key=' . urlencode(AUTO_REELS_CRON_KEY) . '&async=1&slot=' . urlencode($dueSlot);

    // Non-blocking fire-and-forget socket request (returns in <100ms, never slows down visitor/webhook)
    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $fp  = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 1.5, STREAM_CLIENT_CONNECT, $ctx);
    if ($fp) {
        stream_set_blocking($fp, false);
        $req = "GET {$path} HTTP/1.1\r\nHost: {$host}\r\nUser-Agent: SoftNexa-AutoScheduler/1.0\r\nConnection: Close\r\n\r\n";
        @fwrite($fp, $req);
        usleep(120000);
        @fclose($fp);
        return true;
    }

    // Fallback ultra-short cURL kick
    if (function_exists('curl_init')) {
        $ch = curl_init("https://{$host}{$path}");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => 700,
            CURLOPT_NOSIGNAL       => 1,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        @curl_exec($ch);
        curl_close($ch);
        return true;
    }
    return false;
}

// Direct Cron Execution — runs whenever invoked directly (not via SOFTNEXA_REELS_INCLUDED)
if (!defined('SOFTNEXA_REELS_INCLUDED')) {
    $isLocalCron = (PHP_SAPI === 'cli' || PHP_SAPI === 'phpdbg' || empty($_SERVER['REMOTE_ADDR']));
    $reqKey      = trim((string)($_GET['key'] ?? ($_SERVER['argv'][1] ?? '')));
    $isAsync     = (!$isLocalCron && (($_GET['async'] ?? '') === '1'));
    $reqSlot     = trim((string)($_GET['slot'] ?? ''));
    $reqMode     = trim((string)($_GET['mode'] ?? ''));

    if (!$isLocalCron) {
        header('Content-Type: application/json; charset=utf-8');
        if ($reqKey !== AUTO_REELS_CRON_KEY) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid cron key']);
            exit;
        }
        $force = (($_GET['force'] ?? '') === '1');
    } else {
        $cliArgs = array_slice($_SERVER['argv'] ?? [], 1);
        $force = in_array('force', $cliArgs, true);
        foreach ($cliArgs as $ca) {
            if (strpos($ca, 'slot=') === 0) {
                $reqSlot = trim(substr($ca, 5));
            }
        }
    }

    if ($isAsync) {
        @ignore_user_abort(true);
        @set_time_limit(240);
        $ack = json_encode(['ok' => true, 'status' => 'accepted_async', 'slot' => $reqSlot]);
        header('Connection: close');
        header('Content-Length: ' . strlen($ack));
        echo $ack;
        if (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
        } else {
            @ob_flush();
            @flush();
        }
    }

    $pingTag = $isLocalCron
        ? ('CLI:' . PHP_SAPI)
        : ($reqSlot !== '' ? ('AUTO-SLOT:' . $reqSlot) : ($reqMode === 'schedule' ? 'HTTP:SCHEDULE' : 'HTTP'));
    try {
        set_setting('auto_reels_last_cron_ping', date('Y-m-d H:i:s') . ' (' . $pingTag . ')');
    } catch (Exception $e) {}

    // Direct TikTok-only publish mode (?mode=tiktok_only&reel_id=46)
    if ($reqMode === 'tiktok_only') {
        $ttRid = (int)($_GET['reel_id'] ?? 0);
        $ttOnlyRes = publish_reel_tiktok_only($ttRid);
        if (!$isAsync) {
            echo json_encode($ttOnlyRes, JSON_UNESCAPED_UNICODE) . "\n";
        }
        exit;
    }

    // If triggered by built-in auto-scheduler or hourly schedule mode, check & lock due slot first
    if ($reqSlot !== '' || $reqMode === 'schedule') {
        $dueSlot = get_auto_reels_due_slot();
        if ($dueSlot === '') {
            $skipRes = ['ok' => true, 'status' => 'no_slot_due', 'message' => 'No scheduled PKT slot due right now.'];
            if (!$isAsync) echo json_encode($skipRes, JSON_UNESCAPED_UNICODE) . "\n";
            exit;
        }
        // Mark all due slots up to now as done so earlier missed slots never double-post
        $today = date('Y-m-d');
        $nowHm = date('H:i');
        foreach ([trim((string)setting('auto_reels_slot1', '12:00')), trim((string)setting('auto_reels_slot2', '18:00'))] as $sl) {
            if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $sl) && $nowHm >= $sl) {
                mark_auto_reels_slot_done($today . '_' . $sl);
            }
        }
    } else {
        // Direct Hostinger Cron hit at 12:00 / 18:00: also mark current due slot done so auto-scheduler won't duplicate it
        $dueSlot = get_auto_reels_due_slot();
        if ($dueSlot !== '') {
            mark_auto_reels_slot_done($dueSlot);
        }
    }

    $reqReelId = $force ? (int)($_GET['reel_id'] ?? 0) : 0;
    $reqVideo  = $force ? trim((string)($_GET['video'] ?? '')) : '';
    if ($force && $reqReelId <= 0 && $reqVideo !== '') {
        init_reels_queue_table();
        $stMatch = db()->prepare("SELECT id FROM social_reels_queue WHERE video_url LIKE ? ORDER BY id DESC LIMIT 1");
        $stMatch->execute(['%' . basename($reqVideo)]);
        $mRow = $stMatch->fetch(PDO::FETCH_ASSOC);
        if ($mRow) {
            $reqReelId = (int)$mRow['id'];
        }
    }

    $cronRes = publish_next_auto_reel($force, $reqReelId);
    // Also auto-backfill 1 older video to LinkedIn Company Page ONLY (zero FB/IG duplicate) when Company Page ID is set
    $liBackfillRes = null;
    $liTargetCfg = trim((string)setting('li_author_urn', ''));
    if (setting('auto_li_page_backfill', '1') === '1' && $liTargetCfg !== '' && (preg_match('/^\d+$/', $liTargetCfg) || stripos($liTargetCfg, 'organization:') !== false)) {
        $liBackfillRes = publish_next_linkedin_page_backfill();
    }
    try {
        $noteStr = ($cronRes['ok'] ? 'OK: ' : 'NOTE: ') . ($cronRes['message'] ?? '');
        if ($liBackfillRes && empty($liBackfillRes['done'])) {
            $noteStr .= ' | LI Page Backfill: ' . ($liBackfillRes['message'] ?? '');
        }
        set_setting('auto_reels_last_cron_result', $noteStr);
    } catch (Exception $e) {}
    if (!$isAsync) {
        echo json_encode($cronRes, JSON_UNESCAPED_UNICODE) . "\n";
    }
    exit;
}
