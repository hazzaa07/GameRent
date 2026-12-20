<?php
// Spreadsheet OOXML. Teks disimpan sebagai inline string, termasuk teks berawalan '='.
final class ReportWorkbook {
    private static function xml(string $v): string {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u','',$v)??'', ENT_XML1|ENT_QUOTES,'UTF-8');
    }
    private static function sheet(array $rows): string {
        $s='<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><cols><col min="1" max="7" width="25" customWidth="1"/></cols><sheetData>';
        foreach($rows as $i=>$row){
            $s.='<row r="'.($i+1).'">';
            foreach(array_values($row) as $j=>$value){
                $ref=chr(65+$j).($i+1);
                $s.=is_int($value)||is_float($value)?'<c r="'.$ref.'"><v>'.$value.'</v></c>':'<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.self::xml((string)$value).'</t></is></c>';
            }
            $s.='</row>';
        }
        return $s.'</sheetData></worksheet>';
    }
    // ZIP tanpa kompresi supaya tidak membutuhkan ekstensi opsional ZipArchive di XAMPP.
    private static function zip(array $parts): string {
        $body='';$directory='';
        foreach($parts as $name=>$data){
            $len=strlen($data);$crc=crc32($data);$offset=strlen($body);$n=strlen($name);
            $body.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$len,$len,$n,0).$name.$data;
            $directory.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$len,$len,$n,0,0,0,0,0,$offset).$name;
        }
        return $body.$directory.pack('VvvvvVVv',0x06054b50,0,0,count($parts),count($parts),strlen($directory),strlen($body),0);
    }
    public static function build(array $summary,array $rows): string {
        return self::zip([
          '[Content_Types].xml'=>'<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
          '_rels/.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
          'xl/workbook.xml'=>'<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Ringkasan" sheetId="1" r:id="rId1"/><sheet name="Riwayat booking" sheetId="2" r:id="rId2"/></sheets></workbook>',
          'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/></Relationships>',
          'xl/worksheets/sheet1.xml'=>self::sheet($summary),'xl/worksheets/sheet2.xml'=>self::sheet($rows)
        ]);
    }
}
