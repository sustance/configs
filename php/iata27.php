<?php
// Shared on tilde/pubnix as they need useful script to attract more users/sponsors
// This is PHP as that is widely available on Pubnix server = free
// USE:
// Paste this file to public_html folder edit $THIS_YEAR and $data 
// - open with web browser, you have a neet trip summary
// - Cut and past to AI chat and ask questions "Total days in the EU during these trips" "Draw map these trips and coiies"
// PROCESS:
// Phone Scan barcode of every airline boarding pass. Many free apps and cammera con do this.
// Paste barcodes into "$data = ' " below in sequence when online next.
// - IATA barcode only has "day of year" of Julian dates. I have scriot for each year and set "$THIS_YEAR"
// - the first 5 standard IATA fields normally contain all the data i need. After that the IATA standard is not "standard"
// - In rare occasions you need to edit the space sepateted CSV of deviant of codes  
//  I also make entries for road/rail travel to cross borders or link air legs logically
// TODO:
// I could call an external csv file for data and append it from a web page etc but am rarely online at check-in.
// Consider just leapyear/non-leapyear or just tollerate leap years being 1 day out on the gregorian calendar.

// Set the year for Julian date conversion
 $THIS_YEAR = 2027; 
// Convert Julian day to Gregorian date in YYMMDD format
function julianToGregorian($julianDay, $year) {
    $date = new DateTime("$year-01-01");
    $date->add(new DateInterval('P' . ($julianDay - 1) . 'D'));
    return $date->format('ymd');
}

// Abbreviate names (CHUN -> C, KYM -> K, else first letter)
function abbreviateName($name) {
    $name = strtoupper($name);
    if (strpos($name, 'CHUN') !== false) return 'C';
    if (strpos($name, 'KYM') !== false) return 'K';
    return substr($name, 0, 1);
}

// Process a single line of data
function processLine($line, $year) {
    $line = trim($line);
    
    // Skip empty lines
    if (empty($line)) return $line;
    
    // Default output is the original line
    $outputLine = $line;
    
    // Process lines starting with M1, M2, or __
    if (preg_match('/^(M1|M2|__)([a-zA-Z\/]+)\s+([A-Za-z0-9]+)\s+([A-Za-z0-9]{6,8})\s+([A-Za-z0-9]+)\s+(\d{3}[a-zA-Z0-9]+)/', $line, $matches)) {
        $name = $matches[2]; // e.g., MICHAEL/KYM
        $route = $matches[4]; // e.g., PVGHKGCX
        $flight = $matches[5]; // e.g., 0377
        $julianData = $matches[6]; // e.g., 226Y072K0220
        
        // Extract Julian day (first 3 digits)
        $julianDay = substr($julianData, 0, 3);
        $gregorianDate = julianToGregorian((int)$julianDay, $year);
        
        // Extract origin, destination, and airline from route
        $origin = substr($route, 0, 3);
        $destination = substr($route, 3, 3);
        $airline = (strlen($route) > 6) ? substr($route, 6, 2) : '';
        
        // Abbreviate name
        $nameParts = explode('/', $name);
        $lastName = end($nameParts);
        $abbreviatedName = abbreviateName($lastName);
        
        // Build output line: CA, CB, CC, CD, CE, CF, CG
        $outputLine = implode(', ', [
            $gregorianDate,    // CA: Gregorian date
            $abbreviatedName,  // CB: Abbreviated name
            $origin,           // CC: Origin airport
            $destination,      // CD: Destination airport
            $airline,          // CE: Airline code
            $flight,           // CF: Flight number
            $julianDay         // CG: Julian day
        ]);
    }
    
    return $outputLine;
}

// Process all data lines
function processData($data, $year) {
    $lines = explode("\n", $data);
    $output = [];
    
    foreach ($lines as $line) {
        $output[] = processLine($line, $year);
    }
    
    return $output;
}


 $data = ' 
M1MICHAEL/KYM         EX52HZX ZRHHKGLX 0138 346C016G0120 377>8320 O BLX 2A72423512053840 LX LH 992000437391279  1PCY*30602041K09         
M1JI/CHUN             EX52HZX ZRHHKGLX 0138 346C016D0119 377>8320 O BLX 2A72423512053830 LX LH 992004719554828  1PCY*30602041K09       


';

// === FREQUENT FLYER POINTS DATA ===
 $data_ffpoints = '

261212, K, ? ?
261212, C, ? ?


';

// === PARSE FREQUENT FLYER POINTS INTO LOOKUP ARRAY ===
 $ff_points = [];
 $ff_lines = explode("\n", trim($data_ffpoints));
foreach ($ff_lines as $ff_line) {
    $ff_line = trim($ff_line);
    if (empty($ff_line)) continue;
    
    $parts = array_map('trim', explode(',', $ff_line));
    if (count($parts) >= 2) {
        $date = $parts[0];
        $person = $parts[1];
        $marker = isset($parts[2]) ? trim($parts[2]) : '';
        
        $key = $date . '_' . $person;
        if (!empty($marker)) {
            // Initialize as an array to support multiple trips on the same day
            if (!isset($ff_points[$key])) {
                $ff_points[$key] = [];
            }
            $ff_points[$key][] = $marker;
        }
    }
}

// === PROCESS THE DATA ===
 $output = processData($data, $THIS_YEAR);

// === ADD FF POINTS MARKER COLUMN ===
 $output_with_ff = [];
foreach ($output as $line) {
    if (strpos($line, ',') !== false) {
        $parts = array_map('trim', explode(',', $line));
        if (count($parts) >= 2) {
            $date = $parts[0];
            $person = $parts[1];
            $key = $date . '_' . $person;
            
            $marker = '';
            // Pull the next available marker for this specific day/person
            if (isset($ff_points[$key]) && !empty($ff_points[$key])) {
                $marker = array_shift($ff_points[$key]);
            }
            $output_with_ff[] = $line . ', ' . $marker;
        } else {
            $output_with_ff[] = $line;
        }
    } else {
        $output_with_ff[] = $line;
    }
}

// === OUTPUT RESULTS ===
// Using Heredoc syntax to avoid markdown formatting issues with backticks and quotes


echo <<< TRAVEL_CHINA

<pre>CHINA DAYS:
Start  , Days, Holiday
__________________________________
270101 ,   0 , 
 
  TOTAL,   0 , 
  LIMIT, 1xx ,
  
TRIPS & POINTS
Date ,Who,Frm, To , By, Flgt, doy, FFpt
__________________________________
TRAVEL_CHINA;

foreach ($output_with_ff as $line) {
    echo $line . "\n";
}

echo "</php>";

echo <<<NOTES
Notes:
- tr=train, rd=road, fe=ferry, wa=walk
- tr,rd,fe,wa for all border crossings
  and fill continuity gaps in flights 
- X in points col means no points scheme
- ## in points means inferred, not checked
- Nearby Airport/custom code for tr,rd,fe
- Home can be any of HKG/SZX/CAN
- FFpt column: ff=credited, blank=missed

Ja|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec
--+---+---+---+---+---+---+---+---+---+---+---
01| 32| 60| 91|121|152|182|213|244|274|305|335
02| 33| 61| 92|122|153|183|214|245|275|306|336
03| 34| 62| 93|123|154|184|215|246|276|307|337
04| 35| 63| 94|124|155|185|216|247|277|308|338
05| 36| 64| 95|125|156|186|217|248|278|309|339
06| 37| 65| 96|126|157|187|218|249|279|310|340
07| 38| 66| 97|127|158|188|219|250|280|311|341
08| 39| 67| 98|128|159|189|220|251|281|312|342
09| 40| 68| 99|129|160|190|221|252|282|313|343
10| 41| 69|100|130|161|191|222|253|283|314|344
11| 42| 70|101|131|162|192|223|254|284|315|345
12| 43| 71|102|132|163|193|224|255|285|316|346
13| 44| 72|103|133|164|194|225|256|286|317|347
14| 45| 73|104|134|165|195|226|257|287|318|348
15| 46| 74|105|135|166|196|227|258|288|319|349
16| 47| 75|106|136|167|197|228|259|289|320|350
17| 48| 76|107|137|168|198|229|260|290|321|351
18| 49| 77|108|138|169|199|230|261|291|322|352
19| 50| 78|109|139|170|200|231|262|292|323|353
20| 51| 79|110|140|171|201|232|263|293|324|354
21| 52| 80|111|141|172|202|233|264|294|325|355
22| 53| 81|112|142|173|203|234|265|295|326|356
23| 54| 82|113|143|174|204|235|266|296|327|357
24| 55| 83|114|144|175|205|236|267|297|328|358
25| 56| 84|115|145|176|206|237|268|298|329|359
26| 57| 85|116|146|177|207|238|269|299|330|360
27| 58| 86|117|147|178|208|239|270|300|331|361
28| 59| 87|118|148|179|209|240|271|301|332|362
29| - | 88|119|149|180|210|241|272|302|333|363
30| - | 89|120|150|181|211|242|273|303|334|364
31| - | 90| - |151| - |212|243| - |304| - |365


 
- Total lines processed: 
NOTES;
echo count($output_with_ff);
 
// === SAVE TO CSV ===
function saveToCsv($output, $filename) {
    $file = fopen($filename, 'w');
    foreach ($output as $line) {
        if (strpos($line, ',') !== false) {
            fputcsv($file, array_map('trim', explode(',', $line)));
        }
    }
    fclose($file);
}

 $filename = 'iata_' . $THIS_YEAR . 'out.csv'; 
saveToCsv($output_with_ff, $filename);

// === ATTEMPT TO ALSO SAVE A JSON RECORD ===

// Split into lines and clean up
 $lines = array_filter(array_map('trim', explode("\n", $data)));

// Output array
 $records = [];

foreach ($lines as $line) {
    // Skip empty lines and placeholder lines starting with "__"
    if (empty($line)) {
        continue;
    }

    // Split by spaces, but preserve full remainder after 5th field
    $parts = preg_split('/\s+/', $line, 6); // Limit to 6 parts

    if (count($parts) < 5) {
        continue; // Skip malformed lines
    }

    // Extract first 5 fields
    $traveller           = trim($parts[0]);
    $ticket_no           = trim($parts[1]);
    $from_to_airline     = trim($parts[2]);
    $flight_no           = trim($parts[3]);
    $julian_date_class    = trim($parts[4]);
    $remainder           = isset($parts[5]) ? trim($parts[5]) : '';

    // Build record
    $records[] = [
        'Traveller'           => $traveller,
        'Ticket_N0'           => $ticket_no,
        'From_To_Airline'     => $from_to_airline,
        'Flight_No'           => $flight_no,
        'Julian_Date_Class_Other' => $julian_date_class,
        'Remainder_Of_Data'   => $remainder
    ];
}

// Save to JSON file in the same directory
 $jsonFile = __DIR__ . '/iata26_Codes.json';
 $jsonData = json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

if (file_put_contents($jsonFile, $jsonData) !== false) {
    echo "\n- Successfully saved " . count($records) . " records to <br> $jsonFile \n</pre>\n";
} else {
    echo "\n- Failed to write JSON file.</pre> \n";
}
?>
