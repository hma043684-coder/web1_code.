<?php
/** Self-contained PDF 1.4, Latin ASCII for portable built-in Helvetica. */
final class Payslip {
    public static function render(array $r,array $emp): string {
        $ascii=static function(string $s): string {$s=str_replace(['đ','Đ'],['d','D'],$s);$s=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s)?:'';return str_replace(['\\','(',')',"\r","\n"],['\\\\','\\(','\\)',' ',' '],$s);};
        $lines=['NHAN VIET | PHIEU LUONG','Ky luong: '.$r['pay_month'],'Nhan vien: '.$emp['code'].' - '.$emp['full_name'],'Gio cong: '.($r['work_hours']??'-').' / '.($r['standard_hours']??'-'),'Luong theo ky: '.number_format((float)$r['base_salary'],0,',','.').' VND','Phu cap (gom tang ca): '.number_format((float)$r['allowance'],0,',','.').' VND','Trong do tang ca: '.number_format((float)$r['overtime_pay'],0,',','.').' VND','Khau tru: '.number_format((float)$r['deduction'],0,',','.').' VND','THUC NHAN: '.number_format((float)$r['net_salary'],0,',','.').' VND','Chot luc: '.$r['closed_at'],'Mo hinh do an - khong phai chung tu thue/bao hiem.'];
        $stream="0.12 0.28 0.55 rg\nBT /F1 22 Tf 45 780 Td (".$ascii(array_shift($lines)).") Tj /F1 13 Tf 0 -38 Td\n";foreach($lines as $line)$stream.='('.$ascii($line).") Tj 0 -30 Td\n";$stream.="ET\n";
        $objects=['<< /Type /Catalog /Pages 2 0 R >>','<< /Type /Pages /Kids [3 0 R] /Count 1 >>','<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>','<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',"<< /Length ".strlen($stream)." >>\nstream\n$stream".'endstream'];$pdf="%PDF-1.4\n";$offset=[0];foreach($objects as $i=>$obj){$offset[]=strlen($pdf);$pdf.=($i+1)." 0 obj\n$obj\nendobj\n";}$xref=strlen($pdf);$pdf.="xref\n0 6\n0000000000 65535 f \n";foreach(array_slice($offset,1) as $o)$pdf.=sprintf("%010d 00000 n \n",$o);return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }
    public static function download(array $r,array $emp): never {$pdf=self::render($r,$emp);header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="phieu-luong-'.$r['id'].'.pdf"');header('Content-Length: '.strlen($pdf));echo $pdf;exit;}
}
