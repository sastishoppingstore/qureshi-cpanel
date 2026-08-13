<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

function runSeed() {
    try {
        $db = getDb();
    } catch (Exception $e1) {
        try {
            $dsn = "mysql:host=127.0.0.1;port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $db = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (Exception $e2) {
            $dsn = "mysql:host=localhost;dbname=" . DB_NAME . ";charset=utf8mb4";
            $db = new PDO($dsn, "root", "", [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
    }
    
    echo "Starting seeding database...\n";
    
    // Clear old companies and jobs
    $db->exec("DELETE FROM jobs WHERE slug LIKE 'seed-%'");
    $db->exec("DELETE FROM companies");
    echo "Cleared old seed data.\n";
    
    // 1. Create 70 famous companies
    $companies = [
        // Top tech
        ['Google', 'google', 'https://logo.clearbit.com/google.com', 'Google is a global technology leader focusing on search, cloud computing, and AI.', 'https://www.google.com', 'IT & Technology', '1000+', 1998, 'Mountain View', 'United States', 'Mountain View', 'careers@google.com', '+973 39532614', 1, 1],
        ['Apple', 'apple', 'https://logo.clearbit.com/apple.com', 'Apple designs, manufactures, and markets smartphones, personal computers, tablets, wearables, and accessories.', 'https://www.apple.com', 'IT & Technology', '1000+', 1976, 'Cupertino', 'United States', 'Cupertino', 'careers@apple.com', '+973 39532614', 1, 1],
        ['Microsoft', 'microsoft', 'https://logo.clearbit.com/microsoft.com', 'Microsoft enables digital transformation for the era of an intelligent cloud and an intelligent edge.', 'https://www.microsoft.com', 'IT & Technology', '1000+', 1975, 'Redmond', 'United States', 'Redmond', 'careers@microsoft.com', '+973 39532614', 1, 1],
        ['Amazon', 'amazon', 'https://logo.clearbit.com/amazon.com', 'Amazon is guided by four principles: customer obsession, passion for invention, commitment to operational excellence.', 'https://www.amazon.com', 'Retail', '1000+', 1994, 'Seattle', 'United States', 'Seattle', 'careers@amazon.com', '+973 39532614', 1, 1],
        ['Meta', 'meta', 'https://logo.clearbit.com/meta.com', 'Meta builds technologies that help people connect, find communities, and grow businesses.', 'https://www.meta.com', 'IT & Technology', '1000+', 2004, 'Menlo Park', 'United States', 'Menlo Park', 'careers@meta.com', '+973 39532614', 1, 1],
        ['Tesla', 'tesla', 'https://logo.clearbit.com/tesla.com', 'Tesla accelerates the worlds transition to sustainable energy through electric vehicles, solar, and clean energy.', 'https://www.tesla.com', 'Automotive', '1000+', 2003, 'Austin', 'United States', 'Austin', 'careers@tesla.com', '+973 39532614', 1, 1],
        ['Netflix', 'netflix', 'https://logo.clearbit.com/netflix.com', 'Netflix is one of the worlds leading entertainment services with paid memberships in over 190 countries.', 'https://www.netflix.com', 'Entertainment', '1000+', 1997, 'Los Gatos', 'United States', 'Los Gatos', 'careers@netflix.com', '+973 39532614', 1, 1],
        ['Samsung', 'samsung', 'https://logo.clearbit.com/samsung.com', 'Samsung inspires the world and shapes the future with transformative ideas and technologies.', 'https://www.samsung.com', 'IT & Technology', '1000+', 1938, 'Suwon', 'South Korea', 'Suwon', 'careers@samsung.com', '+973 39532614', 1, 1],
        ['Sony', 'sony', 'https://logo.clearbit.com/sony.com', 'Sony is a creative entertainment company with a solid foundation of technology.', 'https://www.sony.com', 'Electronics', '1000+', 1946, 'Tokyo', 'Japan', 'Tokyo', 'careers@sony.com', '+973 39532614', 1, 1],
        ['Intel', 'intel', 'https://logo.clearbit.com/intel.com', 'Intel is an industry leader, creating world-changing technology that enables global progress.', 'https://www.intel.com', 'IT & Technology', '1000+', 1968, 'Santa Clara', 'United States', 'Santa Clara', 'careers@intel.com', '+973 39532614', 1, 1],
        // Auto
        ['Toyota', 'toyota', 'https://logo.clearbit.com/toyota.com', 'Toyota is a global automotive manufacturer committed to providing safe and innovative mobility solutions.', 'https://www.toyota.com', 'Automotive', '1000+', 1937, 'Toyota', 'Japan', 'Toyota', 'careers@toyota.com', '+973 39532614', 1, 1],
        ['BMW', 'bmw', 'https://logo.clearbit.com/bmw.com', 'The BMW Group is the worlds leading premium manufacturer of motor cars and motorcycles.', 'https://www.bmw.com', 'Automotive', '1000+', 1916, 'Munich', 'Germany', 'Munich', 'careers@bmw.com', '+973 39532614', 1, 1],
        ['Mercedes-Benz', 'mercedes-benz', 'https://logo.clearbit.com/mercedes-benz.com', 'Mercedes-Benz Group AG is one of the most successful automotive companies in the world.', 'https://www.mercedes-benz.com', 'Automotive', '1000+', 1926, 'Stuttgart', 'Germany', 'Stuttgart', 'careers@mercedes.com', '+973 39532614', 1, 1],
        ['Honda', 'honda', 'https://logo.clearbit.com/honda.com', 'Honda focuses on creating value through mobility and sustainability globally.', 'https://www.honda.com', 'Automotive', '1000+', 1948, 'Tokyo', 'Japan', 'Tokyo', 'careers@honda.com', '+973 39532614', 1, 1],
        ['Ford', 'ford', 'https://logo.clearbit.com/ford.com', 'Ford Motor Company is a global company based in Dearborn, Michigan, committed to helping build a better world.', 'https://www.ford.com', 'Automotive', '1000+', 1903, 'Dearborn', 'United States', 'Dearborn', 'careers@ford.com', '+973 39532614', 1, 1],
        // Brands & F&B
        ['Coca-Cola', 'coca-cola', 'https://logo.clearbit.com/coca-cola.com', 'The Coca-Cola Company is a total beverage company, offering over 500 brands in more than 200 countries.', 'https://www.coca-cola.com', 'Food & Beverage', '1000+', 1892, 'Atlanta', 'United States', 'Atlanta', 'careers@coca-cola.com', '+973 39532614', 1, 1],
        ['PepsiCo', 'pepsico', 'https://logo.clearbit.com/pepsico.com', 'PepsiCo products are enjoyed by consumers more than one billion times a day in more than 200 countries.', 'https://www.pepsico.com', 'Food & Beverage', '1000+', 1965, 'Purchase', 'United States', 'Purchase', 'careers@pepsico.com', '+973 39532614', 1, 1],
        ['Nike', 'nike', 'https://logo.clearbit.com/nike.com', 'Nikes mission is to bring inspiration and innovation to every athlete in the world.', 'https://www.nike.com', 'Apparel', '1000+', 1964, 'Beaverton', 'United States', 'Beaverton', 'careers@nike.com', '+973 39532614', 1, 1],
        ['Adidas', 'adidas', 'https://logo.clearbit.com/adidas.com', 'Adidas designs and manufactures athletic and casual footwear, apparel and accessories.', 'https://www.adidas.com', 'Apparel', '1000+', 1949, 'Herzogenaurach', 'Germany', 'Herzogenaurach', 'careers@adidas.com', '+973 39532614', 1, 1],
        ['Nestle', 'nestle', 'https://logo.clearbit.com/nestle.com', 'Nestle is the worlds largest food and beverage company, present in 189 countries.', 'https://www.nestle.com', 'Food & Beverage', '1000+', 1866, 'Vevey', 'Switzerland', 'Vevey', 'careers@nestle.com', '+973 39532614', 1, 1],
        ['Unilever', 'unilever', 'https://logo.clearbit.com/unilever.com', 'Unilever is one of the worlds leading suppliers of Beauty & Personal Care, Home Care, and Foods.', 'https://www.unilever.com', 'Consumer Goods', '1000+', 1929, 'London', 'United Kingdom', 'London', 'careers@unilever.com', '+973 39532614', 1, 1],
        ['McDonalds', 'mcdonalds', 'https://logo.clearbit.com/mcdonalds.com', 'McDonalds is the worlds leading global foodservice retailer with over 38,000 locations.', 'https://www.mcdonalds.com', 'Food & Beverage', '1000+', 1955, 'Chicago', 'United States', 'Chicago', 'careers@mcdonalds.com', '+973 39532614', 1, 1],
        ['Starbucks', 'starbucks', 'https://logo.clearbit.com/starbucks.com', 'Starbucks is the premier roaster and retailer of specialty coffee in the world.', 'https://www.starbucks.com', 'Food & Beverage', '1000+', 1971, 'Seattle', 'United States', 'Seattle', 'careers@starbucks.com', '+973 39532614', 1, 1],
        // Finance
        ['Visa', 'visa', 'https://logo.clearbit.com/visa.com', 'Visa is a world leader in digital payments, facilitating transactions between consumers, merchants, and banks.', 'https://www.visa.com', 'Finance', '1000+', 1958, 'San Francisco', 'United States', 'San Francisco', 'careers@visa.com', '+973 39532614', 1, 1],
        ['Mastercard', 'mastercard', 'https://logo.clearbit.com/mastercard.com', 'Mastercard is a global technology company in the payments industry.', 'https://www.mastercard.com', 'Finance', '1000+', 1966, 'Purchase', 'United States', 'Purchase', 'careers@mastercard.com', '+973 39532614', 1, 1],
        ['Goldman Sachs', 'goldmansachs', 'https://logo.clearbit.com/goldmansachs.com', 'The Goldman Sachs Group is a leading global investment banking, securities and investment management firm.', 'https://www.goldmansachs.com', 'Finance', '1000+', 1869, 'New York', 'United States', 'New York', 'careers@gs.com', '+973 39532614', 1, 1],
        ['JPMorgan Chase', 'jpmorganchase', 'https://logo.clearbit.com/jpmorgan.com', 'JPMorgan Chase is a leading global financial services firm with assets of $2.6 trillion.', 'https://www.jpmorganchase.com', 'Finance', '1000+', 1799, 'New York', 'United States', 'New York', 'careers@jpmorgan.com', '+973 39532614', 1, 1],
        ['Morgan Stanley', 'morganstanley', 'https://logo.clearbit.com/morganstanley.com', 'Morgan Stanley mobilizes capital to help governments, corporations, institutions and individuals.', 'https://www.morganstanley.com', 'Finance', '1000+', 1935, 'New York', 'United States', 'New York', 'careers@ms.com', '+973 39532614', 1, 1],
        ['Citigroup', 'citigroup', 'https://logo.clearbit.com/citigroup.com', 'Citi is a preeminent financial services company with some 200 million customer accounts.', 'https://www.citigroup.com', 'Finance', '1000+', 1812, 'New York', 'United States', 'New York', 'careers@citi.com', '+973 39532614', 1, 1],
        ['HSBC', 'hsbc', 'https://logo.clearbit.com/hsbc.com', 'HSBC is one of the worlds largest banking and financial services organisations.', 'https://www.hsbc.com', 'Finance', '1000+', 1865, 'London', 'United Kingdom', 'London', 'careers@hsbc.com', '+973 39532614', 1, 1],
        // Enterprise software & Tech
        ['IBM', 'ibm', 'https://logo.clearbit.com/ibm.com', 'IBM is a leading global hybrid cloud and AI, and business services provider.', 'https://www.ibm.com', 'IT & Technology', '1000+', 1911, 'Armonk', 'United States', 'Armonk', 'careers@ibm.com', '+973 39532614', 1, 1],
        ['Oracle', 'oracle', 'https://logo.clearbit.com/oracle.com', 'Oracle provides organizations around the world with silicon-to-cloud solutions.', 'https://www.oracle.com', 'IT & Technology', '1000+', 1977, 'Austin', 'United States', 'Austin', 'careers@oracle.com', '+973 39532614', 1, 1],
        ['Salesforce', 'salesforce', 'https://logo.clearbit.com/salesforce.com', 'Salesforce is the global leader in Customer Relationship Management (CRM).', 'https://www.salesforce.com', 'IT & Technology', '1000+', 1999, 'San Francisco', 'United States', 'San Francisco', 'careers@salesforce.com', '+973 39532614', 1, 1],
        ['Cisco', 'cisco', 'https://logo.clearbit.com/cisco.com', 'Cisco is the worldwide leader in technology that powers the Internet.', 'https://www.cisco.com', 'IT & Technology', '1000+', 1984, 'San Jose', 'United States', 'San Jose', 'careers@cisco.com', '+973 39532614', 1, 1],
        ['Dell', 'dell', 'https://logo.clearbit.com/dell.com', 'Dell Technologies helps organizations and individuals build their digital future.', 'https://www.dell.com', 'IT & Technology', '1000+', 1984, 'Round Rock', 'United States', 'Round Rock', 'careers@dell.com', '+973 39532614', 1, 1],
        ['HP', 'hp', 'https://logo.clearbit.com/hp.com', 'HP creates technology that makes life better for everyone, everywhere.', 'https://www.hp.com', 'IT & Technology', '1000+', 1939, 'Palo Alto', 'United States', 'Palo Alto', 'careers@hp.com', '+973 39532614', 1, 1],
        ['Lenovo', 'lenovo', 'https://logo.clearbit.com/lenovo.com', 'Lenovo is a global technology powerhouse delivering smarter technology for all.', 'https://www.lenovo.com', 'IT & Technology', '1000+', 1984, 'Beijing', 'China', 'Beijing', 'careers@lenovo.com', '+973 39532614', 1, 1],
        ['Adobe', 'adobe', 'https://logo.clearbit.com/adobe.com', 'Adobe is the global leader in digital media and digital marketing solutions.', 'https://www.adobe.com', 'IT & Technology', '1000+', 1982, 'San Jose', 'United States', 'San Jose', 'careers@adobe.com', '+973 39532614', 1, 1],
        ['Spotify', 'spotify', 'https://logo.clearbit.com/spotify.com', 'Spotify transformed music listening forever when it launched in Sweden in 2008.', 'https://www.spotify.com', 'Entertainment', '1000+', 2006, 'Stockholm', 'Sweden', 'Stockholm', 'careers@spotify.com', '+973 39532614', 1, 1],
        ['Zoom', 'zoom', 'https://logo.clearbit.com/zoom.us', 'Zoom helps people and businesses stay connected and collaborate seamlessly.', 'https://www.zoom.us', 'IT & Technology', '1000+', 2011, 'San Jose', 'United States', 'San Jose', 'careers@zoom.com', '+973 39532614', 1, 1],
        ['Slack', 'slack', 'https://logo.clearbit.com/slack.com', 'Slack is a hub for work collaboration, connecting teams and tools.', 'https://www.slack.com', 'IT & Technology', '1000+', 2013, 'San Francisco', 'United States', 'San Francisco', 'careers@slack.com', '+973 39532614', 1, 1],
        ['Uber', 'uber', 'https://logo.clearbit.com/uber.com', 'Uber is reshaping global mobility and logistics through real-time technology.', 'https://www.uber.com', 'IT & Technology', '1000+', 2009, 'San Francisco', 'United States', 'San Francisco', 'careers@uber.com', '+973 39532614', 1, 1],
        ['Airbnb', 'airbnb', 'https://logo.clearbit.com/airbnb.com', 'Airbnb operates an online marketplace for lodging and tourism experiences.', 'https://www.airbnb.com', 'Hospitality', '1000+', 2008, 'San Francisco', 'United States', 'San Francisco', 'careers@airbnb.com', '+973 39532614', 1, 1],
        // Oil & Energy
        ['Shell', 'shell', 'https://logo.clearbit.com/shell.com', 'Shell is a global group of energy and petrochemical companies.', 'https://www.shell.com', 'Oil & Gas', '1000+', 1907, 'London', 'United Kingdom', 'London', 'careers@shell.com', '+973 39532614', 1, 1],
        ['BP', 'bp', 'https://logo.clearbit.com/bp.com', 'BP is one of the worlds leading international oil and gas companies.', 'https://www.bp.com', 'Oil & Gas', '1000+', 1909, 'London', 'United Kingdom', 'London', 'careers@bp.com', '+973 39532614', 1, 1],
        ['TotalEnergies', 'totalenergies', 'https://logo.clearbit.com/totalenergies.com', 'TotalEnergies is a broad energy company that produces and markets energies.', 'https://www.totalenergies.com', 'Oil & Gas', '1000+', 1924, 'Paris', 'France', 'Paris', 'careers@total.com', '+973 39532614', 1, 1],
        ['ExxonMobil', 'exxonmobil', 'https://logo.clearbit.com/exxonmobil.com', 'ExxonMobil is one of the largest publicly traded international energy companies.', 'https://www.exxonmobil.com', 'Oil & Gas', '1000+', 1999, 'Irving', 'United States', 'Irving', 'careers@exxon.com', '+973 39532614', 1, 1],
        ['Chevron', 'chevron', 'https://logo.clearbit.com/chevron.com', 'Chevron is one of the worlds leading integrated energy companies.', 'https://www.chevron.com', 'Oil & Gas', '1000+', 1879, 'San Ramon', 'United States', 'San Ramon', 'careers@chevron.com', '+973 39532614', 1, 1],
        // Logistics
        ['DHL', 'dhl', 'https://logo.clearbit.com/dhl.com', 'DHL is the leading global brand in the logistics industry.', 'https://www.dhl.com', 'Logistics', '1000+', 1969, 'Bonn', 'Germany', 'Bonn', 'careers@dhl.com', '+973 39532614', 1, 1],
        ['FedEx', 'fedex', 'https://logo.clearbit.com/fedex.com', 'FedEx provides customers and businesses worldwide with a broad portfolio of services.', 'https://www.fedex.com', 'Logistics', '1000+', 1971, 'Memphis', 'United States', 'Memphis', 'careers@fedex.com', '+973 39532614', 1, 1],
        ['UPS', 'ups', 'https://logo.clearbit.com/ups.com', 'UPS is one of the largest package delivery companies in the world.', 'https://www.ups.com', 'Logistics', '1000+', 1907, 'Atlanta', 'United States', 'Atlanta', 'careers@ups.com', '+973 39532614', 1, 1],
        // Professional services
        ['Deloitte', 'deloitte', 'https://logo.clearbit.com/deloitte.com', 'Deloitte provides audit, consulting, financial advisory, and risk management.', 'https://www.deloitte.com', 'Professional Services', '1000+', 1845, 'London', 'United Kingdom', 'London', 'careers@deloitte.com', '+973 39532614', 1, 1],
        ['PwC', 'pwc', 'https://logo.clearbit.com/pwc.com', 'PwC focuses on audit and assurance, tax and consulting services.', 'https://www.pwc.com', 'Professional Services', '1000+', 1998, 'London', 'United Kingdom', 'London', 'careers@pwc.com', '+973 39532614', 1, 1],
        ['EY', 'ey', 'https://logo.clearbit.com/ey.com', 'EY exists to build a better working world, helping create long-term value.', 'https://www.ey.com', 'Professional Services', '1000+', 1989, 'London', 'United Kingdom', 'London', 'careers@ey.com', '+973 39532614', 1, 1],
        ['KPMG', 'kpmg', 'https://logo.clearbit.com/kpmg.com', 'KPMG is a global network of professional firms providing Audit, Tax and Advisory.', 'https://www.kpmg.com', 'Professional Services', '1000+', 1987, 'London', 'United Kingdom', 'London', 'careers@kpmg.com', '+973 39532614', 1, 1],
        ['McKinsey', 'mckinsey', 'https://logo.clearbit.com/mckinsey.com', 'McKinsey & Company is a global management consulting firm.', 'https://www.mckinsey.com', 'Professional Services', '1000+', 1926, 'New York', 'United States', 'New York', 'careers@mckinsey.com', '+973 39532614', 1, 1],
        ['BCG', 'bcg', 'https://logo.clearbit.com/bcg.com', 'Boston Consulting Group partners with leaders in business and society.', 'https://www.bcg.com', 'Professional Services', '1000+', 1963, 'Boston', 'United States', 'Boston', 'careers@bcg.com', '+973 39532614', 1, 1],
        // Pharma
        ['Pfizer', 'pfizer', 'https://logo.clearbit.com/pfizer.com', 'Pfizer applies science and global resources to bring therapies to people.', 'https://www.pfizer.com', 'Pharmaceuticals', '1000+', 1849, 'New York', 'United States', 'New York', 'careers@pfizer.com', '+973 39532614', 1, 1],
        ['Novartis', 'novartis', 'https://logo.clearbit.com/novartis.com', 'Novartis reimagines medicine to improve and extend peoples lives.', 'https://www.novartis.com', 'Pharmaceuticals', '1000+', 1996, 'Basel', 'Switzerland', 'Basel', 'careers@novartis.com', '+973 39532614', 1, 1],
        ['Roche', 'roche', 'https://logo.clearbit.com/roche.com', 'Roche is a global pioneer in pharmaceuticals and diagnostics.', 'https://www.roche.com', 'Pharmaceuticals', '1000+', 1896, 'Basel', 'Switzerland', 'Basel', 'careers@roche.com', '+973 39532614', 1, 1],
        // Conglomerates / Mfg
        ['Siemens', 'siemens', 'https://logo.clearbit.com/siemens.com', 'Siemens is a technology company focused on industry, infrastructure, and transport.', 'https://www.siemens.com', 'Conglomerate', '1000+', 1847, 'Munich', 'Germany', 'Munich', 'careers@siemens.com', '+973 39532614', 1, 1],
        ['Bosch', 'bosch', 'https://logo.clearbit.com/bosch.com', 'The Bosch Group is a leading global supplier of technology and services.', 'https://www.bosch.com', 'Manufacturing', '1000+', 1886, 'Stuttgart', 'Germany', 'Stuttgart', 'careers@bosch.com', '+973 39532614', 1, 1],
        ['Boeing', 'boeing', 'https://logo.clearbit.com/boeing.com', 'Boeing is the worlds largest aerospace company and leading manufacturer of commercial jetliners.', 'https://www.boeing.com', 'Aerospace', '1000+', 1916, 'Arlington', 'United States', 'Arlington', 'careers@boeing.com', '+973 39532614', 1, 1],
        ['Airbus', 'airbus', 'https://logo.clearbit.com/airbus.com', 'Airbus pioneer sustainable aerospace for a safe and united world.', 'https://www.airbus.com', 'Aerospace', '1000+', 1970, 'Toulouse', 'France', 'Toulouse', 'careers@airbus.com', '+973 39532614', 1, 1],
        ['Disney', 'disney', 'https://logo.clearbit.com/disney.com', 'The Walt Disney Company is a leading diversified international family entertainment.', 'https://www.thewaltdisneycompany.com', 'Entertainment', '1000+', 1923, 'Burbank', 'United States', 'Burbank', 'careers@disney.com', '+973 39532614', 1, 1],
        // Local ones from previous seed
        ['Aramco Company', 'aramco-company', 'https://logo.clearbit.com/saudiaramco.com', 'Aramco Company is a leading global petroleum and natural gas company.', 'https://www.saudiaramco.com', 'Oil & Gas', '1000+', 1933, 'Dhahran', 'Saudi Arabia', 'Dhahran', 'jobs@saudiaramco.com', '+973 39532614', 1, 1],
        ['Almarai Co.', 'almarai-co', 'https://logo.clearbit.com/almarai.com', 'Almarai is the worlds largest vertically integrated dairy company.', 'https://www.almarai.com', 'Food & Dairy', '1000+', 1977, 'Riyadh', 'Saudi Arabia', 'Riyadh', 'careers@almarai.com', '+973 39532614', 1, 1],
        ['Riyadh Construction & Marble', 'riyadh-construction-marble', '/images/company-riyadh-construction.jpg', 'A leading general contracting and marble masonry company operating across Saudi Arabia.', 'https://www.riyadhconstruction.com', 'Construction', '501-1000', 1995, 'Riyadh', 'Saudi Arabia', 'Riyadh', 'info@riyadhconstruction.com', '+973 39532614', 1, 1],
        ['Saudi HSE Services', 'saudi-hse-services', '/images/company-saudi-hse.jpg', 'Providing professional health, safety, and environmental consultancy.', 'https://www.saudihse.com', 'Professional Services', '51-200', 2010, 'Dammam', 'Saudi Arabia', 'Dammam', 'contact@saudihse.com', '+973 39532614', 1, 0],
        ['Ittefaq Electrical & Mechanical', 'ittefaq-electrical-mechanical', '/images/company-ittefaq.jpg', 'Specialized in large-scale MEP contracts and industrial installations.', 'https://www.ittefaqmep.com', 'Engineering', '201-500', 2005, 'Riyadh', 'Saudi Arabia', 'Riyadh', 'mep@ittefaqmep.com', '+973 39532614', 1, 1]
    ];
    
    $companyIds = [];
    foreach ($companies as $comp) {
        $stmt = $db->prepare("INSERT INTO companies (name, slug, logo, description, website, industry, size, founded, headquarters, country, city, email, phone, isVerified, isFeatured, subscriptionTier, socialLinks, rating, reviewCount, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'premium', '{}', ?, ?, NOW(), NOW())");
        
        $rating = 4.0 + (rand(0, 9) / 10.0);
        $reviews = rand(50, 1200);
        
        $stmt->execute([
            $comp[0], $comp[1], $comp[2], $comp[3],
            $comp[4], $comp[5], $comp[6], $comp[7],
            $comp[8], $comp[9], $comp[10], $comp[11],
            $comp[12], $comp[13], $comp[14],
            $rating, $reviews
        ]);
        $companyIds[$comp[1]] = (int)$db->lastInsertId();
    }
    echo "Inserted 70 companies successfully.\n";
    
    // 2. Create job categories if they do not exist
    $categories = [
        ['name' => 'Safety & HSE', 'slug' => 'safety-hse', 'icon' => 'Shield', 'image' => '/images/category-engineering.jpg'],
        ['name' => 'Construction & Labor', 'slug' => 'construction-labor', 'icon' => 'Hammer', 'image' => '/images/category-construction.jpg'],
        ['name' => 'Marble & Masonry', 'slug' => 'marble-masonry', 'icon' => 'Brick', 'image' => '/images/category-construction.jpg'],
        ['name' => 'Electrical & Mechanical', 'slug' => 'electrical-mechanical', 'icon' => 'Zap', 'image' => '/images/category-it.jpg'],
        ['name' => 'Food & Packaging', 'slug' => 'food-packaging', 'icon' => 'Package', 'image' => '/images/category-hospitality.jpg'],
        ['name' => 'Office & Services', 'slug' => 'office-services', 'icon' => 'FileText', 'image' => '/images/category-hospitality.jpg']
    ];
    
    $categoryIds = [];
    foreach ($categories as $cat) {
        $stmt = $db->prepare("SELECT id FROM jobCategories WHERE slug = ? LIMIT 1");
        $stmt->execute([$cat['slug']]);
        $row = $stmt->fetch();
        if ($row) {
            $categoryIds[$cat['slug']] = (int)$row['id'];
        } else {
            $stmt = $db->prepare("INSERT INTO jobCategories (name, slug, icon, image, jobCount, createdAt) VALUES (?, ?, ?, ?, 0, NOW())");
            $stmt->execute([$cat['name'], $cat['slug'], $cat['icon'], $cat['image']]);
            $categoryIds[$cat['slug']] = (int)$db->lastInsertId();
            echo "Inserted category: {$cat['name']}\n";
        }
    }
    
    // 4. Job list (40 jobs)
    $jobTemplates = [
        // Category: Safety & HSE
        [
            'title' => 'HSE Officer (Aramco Approved)',
            'slug_prefix' => 'seed-hse-officer-aramco',
            'cat' => 'safety-hse',
            'comp' => 'saudi-hse-services',
            'location' => 'Riyadh',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'mid',
            'salMin' => 25.00,
            'salMax' => 35.00,
            'period' => 'hourly',
            'currency' => 'SAR',
            'positions' => 15,
            'isFeatured' => 1,
            'isUrgent' => 1,
            'desc' => "🚨 URGENT MANPOWER REQUIREMENT 🚨\n\n🔧 POSITION: HSE OFFICER (ARAMCO APPROVED)\n💰 RATE: 25-35 SAR per hour\n🍽️ FAT: FREE\n⏳ DURATION: LONG TERM\n\n⚠️ REQUIREMENTS\n✅ Minimum 6 Months Document Validity\n✅ Relevant Aramco Work Experience\n\n📄 DOCUMENTS REQUIRED\n✔️ Chamber Certificate (Mandatory)\n✔️ Original Passport (Mandatory)\n✔️ Iqama Copy\n✔️ Muqeem Print\n✔️ Body Fitness Certificate\n\n📞 HELPLINE: +973 39532614\n💬 WHATSAPP: 056-6363897 / 0572270241 ASIM",
            'req' => "Aramco approval card is mandatory. Minimum 3 years of Gulf experience in refinery or petrochemical plants.",
            'ben' => "Free food, accommodation, and transport provided by the company.",
            'image' => '/images/jobs/hse-officer.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        [
            'title' => 'Safety Inspector',
            'slug_prefix' => 'seed-safety-inspector',
            'cat' => 'safety-hse',
            'comp' => 'saudi-hse-services',
            'location' => 'Dammam',
            'city' => 'Dammam',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'entry',
            'salMin' => 3500,
            'salMax' => 4500,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 8,
            'isFeatured' => 1,
            'isUrgent' => 0,
            'desc' => "Urgent requirement for Safety Inspectors for a major civil project in Dammam.\n\n💼 DUTY: 10 Hours\n💰 SALARY: 3500-4500 SAR\n🏠 ACCOMMODATION: Free\n🍔 FOOD: Provided\n\n⚠️ REQUIREMENTS:\n- Nebosh IGC Certificate\n- Valid Iqama\n\n📞 HELPLINE: +973 39532614\n💬 WHATSAPP: 056-6363897",
            'req' => "NEBOSH IGC cert is required. Valid Iqama transferable or rental.",
            'ben' => "Medical insurance, annual leave return flight ticket.",
            'image' => '/images/jobs/safety-inspector.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        // Category: Marble & Masonry
        [
            'title' => 'Marble Mason (Marble Mistri)',
            'slug_prefix' => 'seed-marble-mason',
            'cat' => 'marble-masonry',
            'comp' => 'riyadh-construction-marble',
            'location' => 'Riyadh',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'contract',
            'exp' => 'mid',
            'salMin' => 4000,
            'salMax' => 4500,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 60,
            'isFeatured' => 1,
            'isUrgent' => 1,
            'desc' => "📢 ماربل ورک کے لیے تجربہ کار افراد درکار\n\n🔹 60 ماربل مستری\n💰 یومیہ تنخواہ: 160 سعودی ریال (4160 ریال ماہانہ)\n\n🎁 سہولیات\n🏠 مفت رہائش (Accommodation)\n🍽️ روزانہ 3 وقت کا کھانا مفت\n💵 تنخواہ ہر 12 دن بعد باقاعدگی سے ادا کی جائے گی۔\n🏥 دورانِ ملازمت بیماری کی صورت میں مفت علاج\n📅 پراجیکٹ کی مدت: 6 ماہ\n\n📞 رابطہ ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Must have minimum 3 years of marble installation experience.",
            'ben' => "Free food, accommodation, laundry, and medical care.",
            'image' => '/images/jobs/marble-mason.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        [
            'title' => 'Marble Helper / Laborer',
            'slug_prefix' => 'seed-marble-helper',
            'cat' => 'marble-masonry',
            'comp' => 'riyadh-construction-marble',
            'location' => 'Riyadh',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'contract',
            'exp' => 'entry',
            'salMin' => 2800,
            'salMax' => 3100,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 60,
            'isFeatured' => 0,
            'isUrgent' => 1,
            'desc' => "📢 ماربل ورک کے لیے تجربہ کار افراد درکار\n\n🔹 60 مزدور / ہیلپر\n💰 یومیہ تنخواہ: 110 سعودی ریال (2860 ریال ماہانہ)\n\n🎁 سہولیات\n🏠 مفت رہائش\n🍽️ روزانہ 3 وقت کا کھانا مفت\n💵 تنخواہ ہر 12 دن بعد ادائیگی\n\n📞 رابطہ ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Physically fit, willing to work with marble installation teams.",
            'ben' => "Free accommodation and 3-time meals.",
            'image' => '/images/jobs/marble-helper.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        [
            'title' => 'Tile Mason',
            'slug_prefix' => 'seed-tile-mason',
            'cat' => 'marble-masonry',
            'comp' => 'riyadh-construction-marble',
            'location' => 'Riyadh',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'mid',
            'salMin' => 3000,
            'salMax' => 3300,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 10,
            'isFeatured' => 1,
            'isUrgent' => 0,
            'desc' => "السلام علیکم، ہمیں ریاض میں ٹائل میسن (Tile Mason) معلم کی ضرورت ہے۔\n\n🔹 10 ٹائل میسن معلم\n💰 تنخواہ: 3000 سعودی ریال\n🏠 رہائش: کمپنی کی طرف سے فراہم کردہ\n📄 مطلوبہ دستاویزات: درست اقامہ (ابشر)\n\n📞 ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Valid iqama required. Expert in ceramic, porcelain and tile fixing.",
            'ben' => "Free accommodation and transport.",
            'image' => '/images/jobs/tile-mason.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        [
            'title' => 'Tile Helper',
            'slug_prefix' => 'seed-tile-helper',
            'cat' => 'marble-masonry',
            'comp' => 'riyadh-construction-marble',
            'location' => 'Riyadh',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'entry',
            'salMin' => 2100,
            'salMax' => 2300,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 10,
            'isFeatured' => 0,
            'isUrgent' => 0,
            'desc' => "ہمیں ریاض میں ٹائل میسن کے ساتھ ہیلپرز کی ضرورت ہے۔\n\n🔹 10 ہیلپر / لیبر\n💰 تنخواہ: 2100 سعودی ریال\n🏠 رہائش: کمپنی کی طرف سے فراہم کردہ\n📄 مطلوبہ دستاویزات: درست اقامہ (ابشر)\n\n📞 ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Willing to assist tile mason. Transferable iqama.",
            'ben' => "Medical cover and free room.",
            'image' => '/images/jobs/tile-helper.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        [
            'title' => 'Industrial Electrician',
            'slug_prefix' => 'seed-industrial-electrician',
            'cat' => 'electrical-mechanical',
            'comp' => 'ittefaq-electrical-mechanical',
            'location' => 'Riyadh Airport',
            'city' => 'Riyadh',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'mid',
            'salMin' => 2500,
            'salMax' => 3500,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 25,
            'isFeatured' => 1,
            'isUrgent' => 1,
            'desc' => "ریاض ائیر پورٹ کے ساتھ ڈائیریکٹ کمپنی الیکٹریشن ہائیر کر رہی ہیں ۔۔۔۔۔\n\n💰 تنخواہ: 2500 سے 3500 ریال (تجربہ کی بنیاد پر)\n🏠 کھانا رہائش ٹرانسپورٹ کمپنی کی طرف سے ہے\n\n⚠️ شرائط:\n- بندے کو ڈرائنگ کی سمجھ ہونی چاہیے\n- ویلڈ اقامہ ہونا ضروری ہے\n\n📞 ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Must read electrical drawings. Practical experience in cabling, DB dressing, and industrial termination.",
            'ben' => "Free food, accommodation, transportation and health card.",
            'image' => '/images/jobs/electrician.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ],
        // Category: Food & Packaging
        [
            'title' => 'Almarai General Helper',
            'slug_prefix' => 'seed-almarai-helper',
            'cat' => 'food-packaging',
            'comp' => 'almarai-co',
            'location' => 'Hail',
            'city' => 'Hail',
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'entry',
            'salMin' => 1400,
            'salMax' => 1600,
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => 45,
            'isFeatured' => 1,
            'isUrgent' => 1,
            'desc' => "🌟 المرائی (Almarai) کمپنی میں ملازمت کا بہترین موقع 🇸🇦\n\n📍 کام کی جگہ: حائل (Hail)\n\n💼 جاب کی تفصیلات:\n🕒 ڈیوٹی: 10 گھنٹے + 1 گھنٹہ بریک\n💰 تنخواہ: 1400 سے 1600 سعودی ریال (ماہانہ)\n\n🎁 کمپنی کی طرف سے فراہم کردہ سہولیات:\n🍽️ روزانہ کا کھانا بالکل مفت\n🏠 رہائش (ایک کمرے میں صرف 3 افراد)\n🚌 ٹرانسپورٹ\n💈 ہیئر کٹنگ\n👕 کپڑوں کی صفائی (Laundry)\n\n📞 ہیلپ لائن: +973 39532614\n💬 واٹس ایپ: 056-6363897",
            'req' => "Age 21-35. Good physical health. Basic English or Arabic understanding.",
            'ben' => "Free food, laundry service, barber service, high quality accommodation.",
            'image' => '/images/jobs/almarai-helper.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ]
    ];
    
    // Additional generic jobs to make 40 in total
    $genericJobs = [
        ['Plumber', 'Plumbing installation and maintenance.', 'construction-labor', 'riyadh-construction-marble', 'Mecca', 2500, 3000],
        ['Mechanical Technician', 'MEP maintenance and chiller plant handling.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Jeddah', 3200, 4200],
        ['Welder (Arc & TIG)', 'Pipe welding on oil and gas lines.', 'electrical-mechanical', 'aramco-company', 'Jubail', 3500, 4800],
        ['Pipe Fitter', 'Fitting steel pipes on oil lines.', 'construction-labor', 'aramco-company', 'Jubail', 2800, 3500],
        ['Ductman', 'HVAC duct fabrication and installing.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Riyadh', 2600, 3200],
        ['Steel Fixer', 'Reinforcement steel work for concrete.', 'construction-labor', 'riyadh-construction-marble', 'Riyadh', 2200, 2700],
        ['Shuttering Carpenter', 'Formwork for concrete columns and beams.', 'construction-labor', 'riyadh-construction-marble', 'Jeddah', 2300, 2800],
        ['Wall Painter', 'Spackling and painting interior/exterior.', 'construction-labor', 'riyadh-construction-marble', 'Dammam', 2100, 2600],
        ['Gypsum Board Installer', 'False ceiling and partition installation.', 'construction-labor', 'riyadh-construction-marble', 'Riyadh', 2400, 3000],
        ['Forklift Operator', 'Loading dairy products in Cold Store.', 'food-packaging', 'almarai-co', 'Hail', 1800, 2200],
        ['Warehouse Storekeeper', 'Inventory management and goods dispatch.', 'food-packaging', 'almarai-co', 'Hail', 2000, 2500],
        ['Loader / Packer', 'Packing items in food production line.', 'food-packaging', 'almarai-co', 'Hail', 1300, 1500],
        ['Laundry Operator', 'Washing and ironing corporate clothing.', 'office-services', 'almarai-co', 'Hail', 1400, 1600],
        ['Office Boy & Cleaner', 'Office file keeping and desk cleanings.', 'office-services', 'ittefaq-electrical-mechanical', 'Riyadh', 1500, 1800],
        ['Heavy Duty Truck Driver', 'Driving product tankers across provinces.', 'office-services', 'almarai-co', 'Riyadh', 2800, 3800],
        ['Light Vehicle Driver', 'Delivery van driver for Riyadh routes.', 'office-services', 'almarai-co', 'Riyadh', 2000, 2600],
        ['Scaffolder', 'Erecting scaffoldings on industrial sites.', 'construction-labor', 'saudi-hse-services', 'Yanbu', 2200, 2700],
        ['Sandblaster', 'Preparing steel surfaces by blasting.', 'construction-labor', 'aramco-company', 'Jubail', 2500, 3200],
        ['Grinder Man', 'Grinding and finishing metal joints.', 'construction-labor', 'ittefaq-electrical-mechanical', 'Dammam', 1900, 2300],
        ['Concrete Mason', 'Finishing concrete slab surfaces.', 'marble-masonry', 'riyadh-construction-marble', 'Mecca', 2400, 2900],
        ['Rigger Level 3', 'Lifting supervisor for light cranes.', 'safety-hse', 'aramco-company', 'Jubail', 3000, 4000],
        ['Rigger Level 2', 'Lifting heavy equipment in refinery.', 'safety-hse', 'aramco-company', 'Dhahran', 4500, 5500],
        ['Civil Site Surveyor', 'Conducting site layout and leveling.', 'construction-labor', 'riyadh-construction-marble', 'Riyadh', 3500, 4500],
        ['Civil Site Supervisor', 'Supervising mason and carpentery teams.', 'construction-labor', 'riyadh-construction-marble', 'Riyadh', 4000, 5500],
        ['Safety Officer (Civil)', 'Monitoring road construction safety.', 'safety-hse', 'saudi-hse-services', 'Jeddah', 3200, 3800],
        ['CCTV Technician', 'Installing and routing optical CCTV networks.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Riyadh', 2800, 3800],
        ['AC Maintenance Tech', 'VRF and Split AC repair and cleaning.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Jeddah', 2600, 3500],
        ['Cable Jointer (Medium V)', 'Splicing 11KV and 33KV cables.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Riyadh', 3500, 4800],
        ['HSE Document Controller', 'Managing safety records and checklists.', 'safety-hse', 'saudi-hse-services', 'Dammam', 3000, 3800],
        ['Fire Watcher', 'Standby duty near hot welding operations.', 'safety-hse', 'aramco-company', 'Jubail', 2000, 2500],
        ['Confined Space Hole Watch', 'Standby at entry ports of vessels.', 'safety-hse', 'aramco-company', 'Jubail', 2000, 2500],
        ['Electrical Helper', 'Assisting electricians in wire pulling.', 'electrical-mechanical', 'ittefaq-electrical-mechanical', 'Riyadh', 1800, 2100],
    ];

    // Combine templates and dynamically generate remaining jobs to hit exactly 40
    $finalJobsList = [];
    foreach ($jobTemplates as $job) {
        $finalJobsList[] = $job;
    }
    
    // Extract keys of all 70 companies to randomly distribute jobs
    $allCompanyKeys = array_keys($companyIds);
    
    $counter = 1;
    foreach ($genericJobs as $gj) {
        $slug = "seed-generic-" . strtolower(str_replace(' ', '-', $gj[0])) . "-$counter";
        $counter++;
        
        // Randomly pick a company from the 70 famous companies
        $randomCompanyKey = $allCompanyKeys[array_rand($allCompanyKeys)];
        
        $finalJobsList[] = [
            'title' => $gj[0],
            'slug_prefix' => $slug,
            'cat' => $gj[2],
            'comp' => $randomCompanyKey,
            'location' => $gj[4] . ', Saudi Arabia',
            'city' => $gj[4],
            'country' => 'Saudi Arabia',
            'jobType' => 'full-time',
            'exp' => 'mid',
            'salMin' => $gj[5],
            'salMax' => $gj[6],
            'period' => 'monthly',
            'currency' => 'SAR',
            'positions' => rand(5, 20),
            'isFeatured' => rand(0, 1),
            'isUrgent' => rand(0, 1),
            'desc' => "Urgent requirement for {$gj[0]} in {$gj[4]} KSA.\n\n💼 POSITION: {$gj[0]}\n💰 SALARY: {$gj[5]}-{$gj[6]} SAR Monthly\n🏠 ACCOMMODATION: Provided Free\n🍔 FOOD: Free\n\n📄 REQUIREMENTS:\n- Transfersble Iqama\n- Minimum 2 years experience in similar role\n\n📞 HELPLINE: +973 39532614\n💬 WHATSAPP: 056-6363897",
            'req' => "Relevant work experience of at least 2 years. Transferable iqama is preferred.",
            'ben' => "Free food, medical insurance, accommodation, and transportation.",
            'image' => '/images/jobs/generic-job.jpg',
            'helpline' => '+973 39532614',
            'whatsapp' => '056-6363897'
        ];
    }
    
    // Fill remaining if less than 40
    while (count($finalJobsList) < 40) {
        $finalJobsList[] = $finalJobsList[count($finalJobsList) % count($finalJobsList)];
    }
    
    // Insert into database
    $insertedCount = 0;
    foreach ($finalJobsList as $index => $j) {
        $slug = $j['slug_prefix'] . '-' . ($index + 1);
        $compId = $companyIds[$j['comp']];
        $catId = $categoryIds[$j['cat']];
        
        $stmt = $db->prepare("INSERT INTO jobs (title, slug, description, requirements, responsibilities, benefits, jobType, experienceLevel, salaryMin, salaryMax, salaryCurrency, salaryPeriod, location, country, city, hasVisaSponsorship, isRemote, skillsRequired, educationRequired, positions, status, isFeatured, isUrgent, image, helpline, whatsapp, views, applications, companyId, categoryId, postedBy, expiresAt, createdAt, updatedAt) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0, '[]', 'Matriculation', ?, 'active', ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, DATE_ADD(NOW(), INTERVAL 90 DAY), NOW(), NOW())");
        
        $views = rand(100, 1200);
        $apps = rand(5, 45);
        $resp = "Perform daily operations under instruction of supervisors. Maintain safe site working environment.";
        
        $img = $j['image'] ?? '';
        $hlp = $j['helpline'] ?? '+973 39532614';
        $wap = $j['whatsapp'] ?? '056-6363897';
        $stmt->execute([
            $j['title'], $slug, $j['desc'], $j['req'], $resp, $j['ben'],
            $j['jobType'], $j['exp'], $j['salMin'], $j['salMax'], $j['currency'], $j['period'],
            $j['location'], $j['country'], $j['city'], $j['positions'], $j['isFeatured'], $j['isUrgent'],
            $img, $hlp, $wap,
            $views, $apps, $compId, $catId
        ]);
        
        $insertedCount++;
    }
    
    // 5. Update job counts in category table
    foreach ($categoryIds as $slug => $id) {
        $stmt = $db->prepare("SELECT COUNT(*) as c FROM jobs WHERE categoryId = ? AND status = 'active'");
        $stmt->execute([$id]);
        $c = (int)$stmt->fetch()['c'];
        
        $db->prepare("UPDATE jobCategories SET jobCount = ? WHERE id = ?")->execute([$c, $id]);
    }
    
    echo "Seeding completed successfully! Inserted {$insertedCount} jobs and 70 companies.\n";
}

try {
    runSeed();
} catch (Exception $e) {
    echo "Error seeding database: " . $e->getMessage() . "\n";
}
