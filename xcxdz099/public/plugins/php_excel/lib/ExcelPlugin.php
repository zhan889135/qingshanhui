<?php

namespace plugins\php_excel\lib;
include __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelPlugin
{
    /**
     * excel 导入
     * @param $file_info | 文件信息
     * @param $headerRow | 导入列设置
     * @return array 返回参数 code=1 成功 data数据
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Reader\Exception
     */
    public function excelImport($file_info, $headerRow): array
    {
        //获取表格的大小，限制上传表格的大小5M
        if ($file_info['size'] > 5 * 1024 * 1024) return ['code' => 0, 'msg' => '文件大小不能超过5M', 'data' => ''];

        //限制上传表格类型
        $fileExtendName = substr(strrchr($file_info["name"], '.'), 1);

        if ($fileExtendName != 'xls' && $fileExtendName != 'xlsx') return ['code' => 0, 'msg' => '必须为excel表格', 'data' => ''];

        if (is_uploaded_file($file_info['tmp_name'])) {
            // 有Xls和Xlsx格式两种
            if ($fileExtendName == 'xlsx') {
                $objReader = IOFactory::createReader('Xlsx');
            } else {
                $objReader = IOFactory::createReader('Xls');
            }

            $filename = $file_info['tmp_name'];

            $objPHPExcel = $objReader->load($filename);    //$filename可以是上传的表格，或者是指定的表格

            $sheet = $objPHPExcel->getSheet(0);   //excel中的第一张sheet

            $highestRow = $sheet->getHighestRow();        // 取得总行数

            // $highestColumn = $sheet->getHighestColumn(); // 取得总列数

            //循环读取excel表格，整合成数组。如果是不指定key的二维，就用$data[i][j]表示。
            for ($j = 2; $j <= $highestRow; $j++) {
                if (empty($objPHPExcel->getActiveSheet()->getCell("A" . $j)->getValue())) {
                    continue;
                }

                foreach ($headerRow as $k => $v) {
                    $data[$j - 2][$v['rowName']] = $objPHPExcel->getActiveSheet()->getCell($v['intToChr'] . $j)->getValue();
                    if (is_object($data[$j - 2][$v['rowName']])) $data[$j - 2][$v['rowName']] = $data[$j - 2][$v['rowName']]->__toString();
                }
            }

            if (empty($data)) return ['code' => 0, 'msg' => '数据为空', 'data' => ''];

            return ['code' => 1, 'msg' => '导入成功', 'data' => $data];
        }
    }


    /**
     * excel
     * @param array $data 数据data
     * @param array $headerRow 列配置，default 为缺省值，sum 开启列合计，format 指定数字格式，wrap 用于长文本换行
     * @param array $conf fileName 文件名，goodsCount 商城订单商品列数，format 文件格式
     * @param array $subtitle [rowName] string 列名 | [acrossCells] string 跨越列数
     * @return void
     * @throws Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function excelExport(array $data, array $headerRow, array $conf = [], array $subtitle = [])
    {
        /*$headerRow = [
            ['rowName' => 'ID', 'rowVal' => 'id', 'width' => 10],
            ['rowName' => '下单时间', 'rowVal' => 'create_time', 'width' => 30],
            ['rowName' => '订单号', 'rowVal' => 'order_num', 'width' => 30],
            ['rowName' => '订单状态', 'rowVal' => 'is_status', 'width' => 30],
            ['rowName' => '位号信息', 'rowVal' => 'title', 'width' => 30],
            ['rowName' => '预约时间', 'rowVal' => 'time', 'width' => 30],
            ['rowName' => '支付时间', 'rowVal' => 'pay_time', 'width' => 30],
            ['rowName' => '支付金额', 'rowVal' => 'amount', 'width' => 30],
            ['rowName' => '核销码', 'rowVal' => 'cav_code', 'width' => 30],
            ['rowName' => '身份证号', 'rowVal' => 'id_card', 'width' => 30],
            ['rowName' => '姓名', 'rowVal' => 'username', 'width' => 30],
            ['rowName' => '电话', 'rowVal' => 'phone', 'width' => 30],
        ];
        $this->Export($list, $headerRow, ['fileName' => '订单列表']);*/

        //生成文件信息
        if (isset($conf['fileName']) && $conf['fileName']) {
            $fileName = $conf['fileName'];
        } else {
            $fileName = date('YmdHis') . rand(1000, 9999) . rand(1000, 9999);
        }
        $format = $conf['format'] ?? 'Xlsx'; //'Xls'
        $newExcel = new Spreadsheet(); //创建一个新的excel文档

        $objSheet = $newExcel->getActiveSheet(); //获取当前操作sheet的对象
        $objSheet->setTitle($fileName); //设置当前sheet的标题

        $sort = 0;
        //首行标题
        if (isset($conf['fileName']) && $conf['fileName']) {
            //首行标题
            $styleArray = [
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ];
            $objSheet->setCellValue('A1', $conf['title'] ?? $fileName);
            $objSheet->getStyle('A1')->applyFromArray($styleArray);

            // 商城订单首行分区展示统计，其余报表沿用通栏标题。
            if (!isset($conf['goodsCount'])) {
                $objSheet->mergeCells('A1:' . $this->intToChr(count($headerRow) - 1) . '1');
            }
            $sort = 1;
        }

        /** 副标题列 */
        if ($subtitle) {
            $subSort = 0;
            foreach ($subtitle as $key) {
                $objSheet->setCellValue($this->intToChr($subSort) . "2", $key['rowName'] ?? ' ');
                $endSort = $subSort + $key['acrossCells'] - 1;
                $objSheet->mergeCells($this->intToChr($subSort) . "2:" . $this->intToChr($endSort) . "2");
                $subSort = $endSort + 1;
            }
            $sort = 2;
        }

        /** 字段渲染列 */
        $sort += 1;
        $sheetConfig = false; //根据 $headerRow 配置数据读取方式
        //标题栏设置 & 行宽设置
        $headerRowCount = count($headerRow);
        for ($i = 0; $i < $headerRowCount; $i++) {
            $rowLetter = $this->intToChr($i);

            //设置第一栏的标题
            if (is_array($headerRow[$i])) {
                $sheetConfig = true;
                // 动态商品名按文本写入，保留数字开头或带等号的原始标题。
                $objSheet->setCellValueExplicit($rowLetter . $sort, $headerRow[$i]['rowName'], DataType::TYPE_STRING);
                $newExcel->getActiveSheet()->getColumnDimension($rowLetter)->setWidth($headerRow[$i]['width']);
            } else {
                $objSheet->setCellValue($rowLetter . $sort, $headerRow[$i]);
                $newExcel->getActiveSheet()->getColumnDimension($rowLetter)->setWidth(30);
            }
        }

        //样式设置 - 水平、垂直居中
        $styleArray = [
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            ],
        ];
        $lastColumn = $this->intToChr($headerRowCount - 1);
        $lastRow = $sort + count($data);
        $objSheet->getStyle('A1:' . $lastColumn . $lastRow)->applyFromArray($styleArray);

        // 从表头下一行开始写入明细。
        $row_key = $sort + 1;
        if (!$sheetConfig) {
            foreach ($data as $key) {
                foreach ($key as $val) {
                    $rowLetter = $this->intToChr($key);
                    $objSheet->setCellValue($rowLetter . $row_key, $val);
                }
                $row_key++;
            }
        } else {
            foreach ($data as $rowVal) {
                foreach ($headerRow as $key => $val) {
                    $rowLetter = $this->intToChr($key);
                    $value = $rowVal[$val['rowVal']] ?? $val['default'] ?? null;
                    $objSheet->setCellValue($rowLetter . $row_key, $value);
                }
                $row_key++;
            }
        }

        // 仅配置了 sum 的导出增加合计行。SUM 对区域求和时自动忽略文本占位符。
        if ($sheetConfig && array_filter(array_column($headerRow, 'sum'))) {
            $firstRow = $sort + 1;
            $totalRow = $lastRow + 1;
            $objSheet->setCellValue('A' . $totalRow, '合计');
            foreach ($headerRow as $index => $column) {
                if (empty($column['sum'])) continue;
                $letter = $this->intToChr($index);
                // 筛选结果为空时写入零，避免公式引用合计行自身。
                $formula = $data ? "=SUM({$letter}{$firstRow}:{$letter}{$lastRow})" : 0;
                $objSheet->setCellValue($letter . $totalRow, $formula);
                if (isset($column['format'])) {
                    $objSheet->getStyle($letter . $firstRow . ':' . $letter . $totalRow)
                        ->getNumberFormat()->setFormatCode($column['format']);
                }
            }
            $this->formatSummarySheet($objSheet, $headerRow, $sort, $totalRow);
            if (isset($conf['goodsCount'])) {
                // 按明细实际显示的状态统计，每笔订单只计入一个分组。
                $statusCounts = array_count_values(array_column($data, 'status_desc'));
                $this->writeOrderSummary($objSheet, $conf['goodsCount'], $totalRow, $statusCounts);
            }
        }

        // $format只能为 Xlsx 或 Xls
        if ($format == 'Xlsx') {
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        } elseif ($format == 'Xls') {
            header('Content-Type: application/vnd.ms-excel');
        }

        //直接输出文件
        header("Content-Disposition: attachment;filename=" . $fileName . '.' . strtolower($format));
        header('Cache-Control: max-age=0');
        $objWriter = IOFactory::createWriter($newExcel, $format);
        $objWriter->save('php://output');
        exit;
    }

    /** 首行复用末行的合计值，商品件数和金额随明细修改自动更新。 */
    private function writeOrderSummary(Worksheet $sheet, int $goodsCount, int $totalRow, array $statusCounts): void
    {
        // 前五列为订单和收件信息，商品从 F 列开始，后面依次是金额、类型和状态。
        $firstGoodsIndex = 5;
        $amountIndex = $firstGoodsIndex + $goodsCount;
        $amount = $this->intToChr($amountIndex);
        $last = $this->intToChr($amountIndex + 2);
        $sheet->setCellValue('A1', '青山荟 · 订单汇总');
        $sheet->setCellValue('B1', '商品种类  ' . $goodsCount . ' 种');
        $sheet->getStyle('B1:C1')->getAlignment()->setShrinkToFit(true);

        // 按笔数从多到少排列，状态较多时按完整分组换行。
        arsort($statusCounts);
        $lines = [];
        $line = '订单数 ' . ($totalRow - 3) . ' 笔';
        foreach ($statusCounts as $status => $count) {
            $label = ($status === '' ? '未标注' : $status) . ' ' . $count . ' 笔';
            $next = $line . ' · ' . $label;
            if (mb_strwidth($next, 'UTF-8') > 80) {
                $lines[] = $line;
                $line = $label;
            } else {
                $line = $next;
            }
        }
        $lines[] = $line;
        $sheet->mergeCells('D1:E1')->setCellValue('D1', implode("\n", $lines));
        $sheet->getStyle('D1')->getFont()->setSize(9);
        $sheet->getStyle('D1')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(max(25, count($lines) * 14 + 5));
        $sheet->mergeCells("{$amount}1:{$last}1");
        $sheet->setCellValue("{$amount}1", "={$amount}{$totalRow}");
        $sheet->getStyle("{$amount}1")->getNumberFormat()->setFormatCode('"订单总额  ¥"#,##0.00');

        // 每个商品列上方对应它自己的总数，空结果时避免生成反向求和区域。
        $total = 0;
        if ($goodsCount > 0) {
            $firstGoods = $this->intToChr($firstGoodsIndex);
            $lastGoods = $this->intToChr($amountIndex - 1);
            $total = "=SUM({$firstGoods}{$totalRow}:{$lastGoods}{$totalRow})";
            for ($index = $firstGoodsIndex; $index < $amountIndex; $index++) {
                $letter = $this->intToChr($index);
                $sheet->setCellValue($letter . '1', "={$letter}{$totalRow}");
            }
            $sheet->getStyle("{$firstGoods}1:{$lastGoods}1")->getNumberFormat()->setFormatCode('#,##0" 件"');
        }
        $sheet->setCellValue('C1', $total);
        $sheet->getStyle('C1')->getNumberFormat()->setFormatCode('"商品总量  "#,##0" 件"');
    }

    /** 为带合计行的导出设置表头、分列样式和行高，列位置随商品种类动态计算。 */
    private function formatSummarySheet(Worksheet $sheet, array $columns, int $headerRow, int $totalRow): void
    {
        $last = $this->intToChr(count($columns) - 1);
        $firstRow = $headerRow + 1;
        $lastRow = $totalRow - 1;
        $sheet->setShowGridlines(false);
        $sheet->freezePane('B' . $firstRow);
        $sheet->getTabColor()->setRGB('167364');
        $sheet->getSheetView()->setZoomScale(90);
        // 明细、空单元格、首行统计和末行合计均使用完整细边框。
        $sheet->getStyle("A1:{$last}{$totalRow}")->applyFromArray([
            'font' => ['name' => 'Microsoft YaHei', 'size' => 9, 'color' => ['rgb' => '243D49']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'B4C9CB']]],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(25);
        $sheet->getStyle("A1:{$last}1")->applyFromArray([
            'font' => ['size' => 10, 'bold' => true, 'color' => ['rgb' => '104D45']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2F1ED']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $header = $sheet->getStyle("A{$headerRow}:{$last}{$headerRow}");
        $header->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '28475A']],
            'alignment' => ['wrapText' => true],
            'borders' => ['vertical' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'FFFFFF']]],
        ]);

        // 合计独立于筛选区域，所有列仍按导出的完整明细求和。
        $sheet->getRowDimension($totalRow)->setRowHeight(24);
        $sheet->getStyle("A{$totalRow}:{$last}{$totalRow}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'font' => ['size' => 10, 'bold' => true, 'color' => ['rgb' => '104D45']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D4EBE4']],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '4D9486']]],
        ]);

        // 交替底色方便沿同一订单横向核对数量，长地址单独增加行高。
        for ($row = $firstRow; $row <= $lastRow; $row++) {
            $sheet->getRowDimension($row)->setRowHeight(21);
            if (($row - $firstRow) % 2 == 1) {
                $sheet->getStyle("A{$row}:{$last}{$row}")->getFill()->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F0F6F6');
            }
        }
        $headerLines = 1;
        foreach ($columns as $index => $column) {
            $letter = $this->intToChr($index);
            // 为筛选按钮和内边距预留宽度，中文按两个字符计。
            $width = max(1, $column['width'] - 4);
            $headerLines = max($headerLines, ceil(mb_strwidth($column['rowName'], 'UTF-8') / $width));
            if (!empty($column['sum'])) {
                $color = isset($column['format']) ? '10564E' : '167364';
                $sheet->getStyle($letter . $headerRow)->getFill()->getStartColor()->setRGB($color);
            }
            if (isset($column['format'])) {
                $sheet->getStyle("{$letter}{$firstRow}:{$letter}{$totalRow}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
            }
            if ($firstRow > $lastRow) continue;

            $body = $sheet->getStyle("{$letter}{$firstRow}:{$letter}{$lastRow}");
            if (!empty($column['wrap'])) {
                $body->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1)->setWrapText(true);
                // 默认列宽单位约 7 像素，9 磅微软雅黑的半角字符约 6 像素。
                $capacity = max(1, (int)floor($width * 7 / 6));
                for ($row = $firstRow; $row <= $lastRow; $row++) {
                    $text = (string)$sheet->getCell($letter . $row)->getValue();
                    $lines = 0;
                    foreach (explode("\n", $text) as $line) {
                        $lines += max(1, ceil(mb_strwidth($line, 'UTF-8') / $capacity));
                    }
                    if ($lines > 1) {
                        $sheet->getRowDimension($row)->setRowHeight(min(409, $lines * 14 + 4));
                    }
                }
            } elseif (isset($column['format'])) {
                $body->getFont()->setBold(true)->getColor()->setRGB('10564E');
            } elseif (!empty($column['sum'])) {
                $body->getFont()->setBold(true)->getColor()->setRGB('126458');
                // 数量保留数值类型，文本短横线使用浅灰色。
                $body->getNumberFormat()->setFormatCode('0;-0;0;[Color16]@');
            } else {
                $body->getAlignment()->setShrinkToFit(true);
            }
        }
        $sheet->getRowDimension($headerRow)->setRowHeight(max(23, $headerLines * 14 + 5));
        if ($lastRow >= $firstRow) {
            $sheet->setAutoFilter("A{$headerRow}:{$last}{$lastRow}");
        }

    }

    /** 将从零开始的列序号转换为 Excel 列名，支持 Z、AA、AAA 等动态列。 */
    public function intToChr($num)
    {
        return Coordinate::stringFromColumnIndex($num + 1);
    }
}
