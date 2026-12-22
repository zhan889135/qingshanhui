<?php

namespace plugins\php_excel\lib;
include __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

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
     * @param array $headerRow 首行数据data
     * @param array $conf [fileName] string 文件名 | [format] string 文件格式后缀 xls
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
            $objSheet->setCellValue('A1', $fileName);
            $objSheet->getStyle('A1')->applyFromArray($styleArray);

            $length = count($headerRow) - 1;
            $objSheet->mergeCells('A1:' . $this->intToChr($length) . '1');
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
                $objSheet->setCellValue($rowLetter . $sort, $headerRow[$i]['rowName']);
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
        $newExcel->getActiveSheet()->getStyle('A1:' . $this->intToChr($headerRowCount) . (count($data) + 2))->applyFromArray($styleArray);

        //第二行起，每一行的值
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
                    $objSheet->setCellValue($rowLetter . $row_key, $rowVal[$val['rowVal']]);
                }
                $row_key++;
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

    public function intToChr($num)
    {
        $data = [];
        for ($i = 0; $i <= 701; $i++) {
            $y = ($i / 26);
            if ($y >= 1) {
                $y = intval($y);
                $data[$i] = chr($y + 64) . chr($i - $y * 26 + 65);
            } else {
                $data[$i] = chr($i + 65);
            }
        }
        return $data[$num];
    }
}