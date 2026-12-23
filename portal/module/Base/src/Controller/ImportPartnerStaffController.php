<?php

namespace Base\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

use Base\Model\PartnerStaffTable;
use Base\Form\ImportPartnerStaffForm;
use Account\Model\CardPartnerTable;

use Laminas\Session\Container;

class ImportPartnerStaffController extends AbstractActionController
{
    private $staffTable;
    private $cardPartnerTable;

    public function __construct(PartnerStaffTable $staffTable, CardPartnerTable $cardPartnerTable)
    {
        $this->staffTable           = $staffTable;
        $this->cardPartnerTable     = $cardPartnerTable;
    }

    public function indexAction()
    {
        $iDataTotal     = 0;
        $iErrorTotal    = 0;
        $iSuccessTotal  = 0;
        $errMessage     = array();
        $aSuccessData   = array();
        $aErrorData     = array();
        $aPhoneList     = array();

        $sBasePath = $_SERVER['DOCUMENT_ROOT'] . '/import/import-file';
        if (!is_dir($sBasePath)) {
            mkdir($sBasePath, 0777, true);
        }

        $oForm = new ImportPartnerStaffForm;
        if ($this->getRequest()->isPost()) {
            $aPostData = array_merge_recursive(
                $this->getRequest()->getPost()->toArray(),
                $this->getRequest()->getFiles()->toArray()
            );

            if ($aPostData['staff_list']['size'] > 10000000) {
                array_push($errMessage, 'Kích cỡ của file quá lớn');
            } else if ($aPostData['staff_list']['size'] == 0) {
                array_push($errMessage, 'File không tồn tại!');
            }

            $sExtension = explode('.', $aPostData['staff_list']['name']);
            if (!in_array(end($sExtension), array('xlsx'))) {
                array_push($errMessage, 'Định dạng của file không đúng!');
            }

            if (!$errMessage) {
                $oForm->setData($aPostData);
                if ($oForm->isValid()) {
                    $aData = $oForm->getData();
                    $srcFile = str_replace('./public/import/import-file', $sBasePath, $aData['staff_list']['tmp_name']);
                    $reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
                    $reader->setReadDataOnly(true);
                    $spreadsheet = $reader->load($srcFile);
                    $aDataSheet = $spreadsheet->getActiveSheet()->toArray();
                    if (is_file($srcFile)) {
                        unlink($srcFile);
                    }

                    if (count($aDataSheet) > 1000) {
                        array_push($errMessage, 'Dữ liệu đầu vào đã lớn hơn 1000 dòng!');
                    }

                    $aKeyTemplate = ["stt", "department_id", "name", "mobile", "email", "chuc_danh", "han_muc_thang", "han_muc_ngay", "note"];
                    $iCountItem = count($aKeyTemplate);
                    if ($iCountItem != count($aDataSheet['0'])) {
                        array_push($errMessage, 'Dữ liệu đầu vào không phù hợp!');
                    }

                    if (!$errMessage) {
                        foreach ($aDataSheet as $item) {
                            if (is_numeric($item[0]) && ($item[0] >= 1)) {
                                $aRecord = array_combine($aKeyTemplate, $item);
                                
                                $aRecord['name']        = $this->processDataInput($aRecord['name']);
                                $aRecord['mobile']      = $this->processDataInput($aRecord['mobile']);
                                $aRecord['email']       = $this->processDataInput($aRecord['email']);
                                $aRecord['chuc_danh']   = $this->processDataInput($aRecord['chuc_danh']);
                                
                                $aPhoneList[] = $aRecord['mobile'];
                                $valid = $this->validateData($aRecord);
                                if (!is_null($valid)) {
                                    $aRecord['error'] = $valid;
                                    array_push($aErrorData, $aRecord);
                                } 
                                else {
                                    array_push($aSuccessData, $aRecord);
                                }
                            }
                        }
                        
                        if (count($aPhoneList) != count(array_unique($aPhoneList))) {
                            array_push($errMessage, 'Dữ liệu số điện thoại trong file đã bị trùng nhau!');
                            $aSuccessData = array();
                            $aErrorData = array();
                        } else {
                            $container = new Container('initPage');
                            $container->staff_list = $aSuccessData;
                        }
                    }
                }
            }
        }

        $iSuccessTotal  = count($aSuccessData);
        $iErrorTotal    = count($aErrorData);
        $iDataTotal     = $iSuccessTotal + $iErrorTotal;

        return new ViewModel([
            'errMessage'                => $errMessage,
            'oForm'                     => $oForm,
            'aSuccessData'              => $aSuccessData,
            'aErrorData'                => $aErrorData,
            'aPhoneList'                => $aPhoneList,
            'iSuccessTotal'             => $iSuccessTotal,
            'iErrorTotal'               => $iErrorTotal,
            'iDataTotal'                => $iDataTotal,
            'optionPhongBan'            => $this->optionPhongBan(),
            'optionChucDanh'            => $this->CommonOption()->optionChucDanh(),
        ]);
    }

    public function addAction()
    {
        $Account = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );
        if ($this->getRequest()->isPost()) {
            $aPostData = $this->getRequest()->getPost()->toArray();
            $key = $aPostData['act'];
            $container = new Container('initPage');
            $aData =  $container->staff_list;
            if ($key == "add" && !empty($aData)) {
                foreach ($aData as $item) {
                    $item["name"] = mb_strtoupper($item["name"], 'UTF-8');
                    $item['create_date'] = date("Y-m-d H:i:s");

                    unset($item["stt"]);
                    $this->staffTable->add(array_merge($item, $Account));
                }
                unset($container->staff_list);
            }
        }

        echo 1;
        exit;
    }

    protected function validateData(&$aData = array())
    {
        $iHasErr = false;
        $aErrorMessage = array();
        if ($this->checkNotEmpty($aData['department_id'])) {
            array_push($aErrorMessage, ($this->checkNotEmpty($aData['department_id'], "phòng ban")));
            $iHasErr = true;
        } else {
            if (!$this->processOption($aData['department_id'], $this->optionPhongBan())) {
                array_push($aErrorMessage, ("Nhập sai hoặc không tồn tại phòng ban."));
                $iHasErr = true;
            }
        }

        if ($this->checkNotEmpty($aData['name'])) {
            array_push($aErrorMessage, ($this->checkNotEmpty($aData['name'], "tên nhân viên")));
            $iHasErr = true;
        }

        if ($this->checkNotEmpty($aData['mobile'])) {
            array_push($aErrorMessage, ($this->checkNotEmpty($aData['mobile'], "điện thoại")));
            $iHasErr = true;
        } else {
            if ($this->checkPhone($aData['mobile'])) {
                array_push($aErrorMessage, ($this->checkPhone($aData['mobile'])));
                $iHasErr = true;
            }
        }

        if ($this->checkNotEmpty($aData['chuc_danh'])) {
            array_push($aErrorMessage, ($this->checkNotEmpty($aData['chuc_danh'], "chức vụ")));
            $iHasErr = true;
        } else {
            if (!$this->processOption($aData['chuc_danh'], $this->CommonOption()->optionChucDanh())) {
                array_push($aErrorMessage, "Nhập sai hoặc không tồn tại chức vụ.");
                $iHasErr = true;
            }
        }

        if ($this->checkNotEmpty($aData['han_muc_thang'])) {
            array_push($aErrorMessage, ($this->checkNotEmpty($aData['han_muc_thang'], "hạn mức tháng")));
            $iHasErr = true;
        }

        if ($this->checkFormatHanMuc($aData['han_muc_thang'])) {
            array_push($aErrorMessage, ($this->checkFormatHanMuc($aData['han_muc_thang'], "tháng")));
            $iHasErr = true;
        }

        if ($this->checkFormatHanMuc($aData['han_muc_ngay'])) {
            array_push($aErrorMessage, ($this->checkFormatHanMuc($aData['han_muc_ngay'], "ngày")));
            $iHasErr = true;
        }

        if ($this->checkHanMuc($aData['han_muc_thang'], $aData['han_muc_ngay'])) {
            array_push($aErrorMessage, ($this->checkHanMuc($aData['han_muc_thang'], $aData['han_muc_ngay'])));
            $iHasErr = true;
        }

        if ($iHasErr == true) {
            return $aErrorMessage;
        }

        $aData['chuc_danh'] = $this->processOption($aData['chuc_danh'], $this->CommonOption()->optionChucDanh());
        $aData['department_id'] = $this->processOption($aData['department_id'], $this->optionPhongBan());
        return null;
    }

    protected function checkPhone($phone)
    {
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );

        $regex = "/(0)+([0-9]{9,10})\b/";
        if (!preg_match($regex, $phone)) {
            return "Định dạng số điện thoại không đúng.";
        }

        if ($this->staffTable->findOneByPhone($phone, $aFilterOption))
            return 'Số điện thoại đã tồn tại';

        return null;
    }

    protected function checkNotEmpty($value, $title = "")
    {
        if (!empty(trim($value)))
            return null;

        return "Dữ liệu " . $title . " đang để trống.";
    }

    protected function checkFormatHanMuc($value, $title = "")
    {
        if (!is_numeric($value))
            return "Định dạng số của hạn mức " . $title . " không đúng.";

        if ($value < 0)
            return  "Hạn mức " . $title . " không thể nhỏ hơn 0.";

        return null;
    }

    protected function checkHanMuc($iHanMucThang = 0, $iHanMucNgay = 0)
    {
        if ($iHanMucThang < $iHanMucNgay) {
            return "Hạn mức tháng không được nhỏ hơn hạn mức ngày";
        }
        $aFilterData = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'id'                => $this->CurrentAccount()->id,
        );

        $infoData = $this->cardPartnerTable->getDataV2($aFilterData);

        if ((int)$infoData['partner_limit'] < (int)$iHanMucThang || (int)$infoData['partner_limit'] < (int)$iHanMucNgay) {
            return 'Hạn mức công ty không được nhỏ hơn hạn mức tháng hoặc hạn mức ngày.';
        }

        return null;
    }

    protected function processOption($sValue, $option = array())
    {
        $sValue  = strtolower($this->convert_vi_to_en($sValue));
        foreach ($option as $index => $item) {
            if (strcasecmp($sValue, $this->convert_vi_to_en($item)) == 0) {
                return $index;
            }
        }

        return 0;
    }

    protected function optionPhongBan()
    {
        $aFilterOption = array(
            'company_id'        => $this->CurrentAccount()->company_id,
            'province_id'       => $this->CurrentAccount()->province_id,
            'partner_id'        => $this->CurrentAccount()->id,
        );
        return $this->PartnerDepartmentOption()->optionPartnerDepartmentFull($aFilterOption);
    }

    protected function convert_vi_to_en($str)
    {
        $str = preg_replace("/(à|á|ạ|ả|ã|â|ầ|ấ|ậ|ẩ|ẫ|ă|ằ|ắ|ặ|ẳ|ẵ)/", "a", $str);
        $str = preg_replace("/(è|é|ẹ|ẻ|ẽ|ê|ề|ế|ệ|ể|ễ)/", "e", $str);
        $str = preg_replace("/(ì|í|ị|ỉ|ĩ)/", "i", $str);
        $str = preg_replace("/(ò|ó|ọ|ỏ|õ|ô|ồ|ố|ộ|ổ|ỗ|ơ|ờ|ớ|ợ|ở|ỡ)/", "o", $str);
        $str = preg_replace("/(ù|ú|ụ|ủ|ũ|ư|ừ|ứ|ự|ử|ữ)/", "u", $str);
        $str = preg_replace("/(ỳ|ý|ỵ|ỷ|ỹ)/", "y", $str);
        $str = preg_replace("/(đ)/", "d", $str);
        $str = preg_replace("/(À|Á|Ạ|Ả|Ã|Â|Ầ|Ấ|Ậ|Ẩ|Ẫ|Ă|Ằ|Ắ|Ặ|Ẳ|Ẵ)/", "A", $str);
        $str = preg_replace("/(È|É|Ẹ|Ẻ|Ẽ|Ê|Ề|Ế|Ệ|Ể|Ễ)/", "E", $str);
        $str = preg_replace("/(Ì|Í|Ị|Ỉ|Ĩ)/", "I", $str);
        $str = preg_replace("/(Ò|Ó|Ọ|Ỏ|Õ|Ô|Ồ|Ố|Ộ|Ổ|Ỗ|Ơ|Ờ|Ớ|Ợ|Ở|Ỡ)/", "O", $str);
        $str = preg_replace("/(Ù|Ú|Ụ|Ủ|Ũ|Ư|Ừ|Ứ|Ự|Ử|Ữ)/", "U", $str);
        $str = preg_replace("/(Ỳ|Ý|Ỵ|Ỷ|Ỹ)/", "Y", $str);
        $str = preg_replace("/(Đ)/", "D", $str);
        //$str = str_replace(" ", "-", str_replace("&*#39;","",$str));
        return trim($str);
    }
    
    protected function processDataInput($str)
    {
        $sResult = '';
        $str = trim($str);
        if ( !empty($str) ) {
            $sResult = strip_tags($str);
        }
        
        return $sResult;
    }
}
