<?php
namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;
use Application\Model\CronJobLogTable;
use Report\Export\DownloadStatementExport;

class CJStatementController extends AbstractActionController
{
    private $cpStatementReport;
    private $cardPayTranReport;
    private $cronJobLogTable;
    
    private $statement_date = '2022-09-26'; // 2022-03-30, 2022-09-26   date('Y-m-26');
    private $year           = 2022;
    private $month          = 9;
    
    private $secret_key     = 'change-me';
    
    public function __construct(
        CPStatementReport $cpStatementReport, 
        CardPayTransReport $cardPayTranReport, 
        CronJobLogTable $cronJobLogTable
    ) {
        
        //ini_set('display_errors', 1);
        
        $this->cpStatementReport             = $cpStatementReport;
        $this->cardPayTranReport             = $cardPayTranReport;
        $this->cronJobLogTable               = $cronJobLogTable;
        
        $this->statement_date = date('Y-m-26');
        $oDateTime      = new \Datetime($this->statement_date);
        $this->year     = (int)$oDateTime->format('Y');
        $this->month    = (int)$oDateTime->format('m');
    }
    
    public function saveFileAction()
    {
        $aDataRequest = array(
            'company_id'        => (int)$this->params()->fromPost('company_id', 2),
            'log_id'            => (int)$this->params()->fromPost('log_id', 0),
            'signature'         => $this->params()->fromPost('signature', ''),
        );
        
        $this->validateParam($aDataRequest);
        $this->checkSignature($aDataRequest);
        
        $aLogData = $this->cronJobLogTable->getListV1($aDataRequest);
        $iTotalLogData  = (int)$aLogData->count();
        $iLimit         = 50;
        $iOffset        = $iTotalLogData * $iLimit;

        //$iLimit         = 100;
        //$iOffset        = 200;
        /*
        $sNoteLog = "Total Log Data: ". $iTotalLogData .", Limit: ". $iLimit .", Offset: ". $iOffset;
        echo $sNoteLog; 
        exit();
        */
        
        $aFilter = [
            'company_id'        => $aDataRequest['company_id'],
            'statement_date'    => $this->statement_date,
            'limit'             => $iLimit,
            'offset'            => $iOffset
        ];
        $aResultStatement = $this->cpStatementReport->getListSaveFile($aFilter);
        
        $optionProvince         = $this->CommonOption()->optionProvince();
        $optionProvinceCode     = $this->CommonOption()->optionProvinceCode();
        
        
        foreach ($aResultStatement as $aInfoStatement) {
            $oDateTime = new \DateTime($aInfoStatement['deb_statement_tdate']);
            $oDateTime->modify("-1 second");
            $sToDate = $oDateTime->format('Y-m-d H:i:s');
            
            $aFilterTrans = array(
                'company_id'                => $aInfoStatement['company_id'],
                'card_partner_id'           => $aInfoStatement['card_partner_id'],
                'from-date'                 => $aInfoStatement['deb_statement_fdate'],
                'to-date'                   => $sToDate,
            );
            
            $aResultTrans = $this->cardPayTranReport->getListDetailStatementV2($aFilterTrans);
            
            $aOption = array(
             'filter'                => $aFilterTrans,
             'optionProvince'        => $optionProvince,
             'optionProvinceCode'    => $optionProvinceCode,
            );
            
            $oDownloadStatementExport = new DownloadStatementExport();
            $oDownloadStatementExport->saveFile($aResultTrans, $aInfoStatement, $aOption);
        
        }
        
        $sNoteLog = "Total Log Data: ". $iTotalLogData .", Limit: ". $iLimit .", Offset: ". $iOffset;
        $aUpdateLog = [
            'note'          => $sNoteLog,
            'completed_at'  => date('Y-m-d H:i:s')
        ];
        $this->cronJobLogTable->update($aDataRequest['log_id'], $aUpdateLog);
        echo "Save file - Finish";
        exit();
        
    }
    
    public function zipFileAction()
    {
        
        $aDataRequest = array(
            'company_id'        => (int)$this->params()->fromPost('company_id', 2),
            'log_id'            => (int)$this->params()->fromPost('log_id', 0),
            'signature'         => $this->params()->fromPost('signature', ''),
        );
        
        $this->validateParam($aDataRequest);
        $this->checkSignature($aDataRequest);
        
        
        $sDirectory = $_SERVER['DOCUMENT_ROOT'];
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . 'data-file';
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . 'sao-ke';
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . $this->year;
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . $this->month;
        
        if ( is_dir($sDirectory) === true ) {
            $aScan = scandir($sDirectory);
            foreach($aScan as $key => $value) {
                if ( !in_array($value, array(".","..")) ) {
                    if( is_dir($sDirectory . DIRECTORY_SEPARATOR . $value) ) {
                    
                        $sFileZip = $sDirectory . DIRECTORY_SEPARATOR . $value .'.zip';
                        $rootPath = realpath($sDirectory . DIRECTORY_SEPARATOR . $value);
                        // Xóa file đã tồn tại
                        
                        if ( file_exists($sFileZip) ) {
                            // @unlink($sFileZip);
                        }
                        
                        
                        $oZipArchive = new \ZipArchive();
                        $oZipArchive->open($sFileZip, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
                        
                        $files = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($rootPath),
                        \RecursiveIteratorIterator::LEAVES_ONLY
                        );
                        
                        foreach ($files as $name => $file) {
                        
                            if ( !$file->isDir() ) {
                                // Get real and relative path for current file
                                $filePath = $file->getRealPath();
                                $relativePath = substr($filePath, strlen($rootPath) + 1);
                                
                                // Add current file to archive
                                $oZipArchive->addFile($filePath, $relativePath);
                            }
                        }
                        
                        // Zip archive will be created only after closing object
                        $oZipArchive->close();
                    
                    }
                }
            }
        
        }
        

        $this->cronJobLogTable->update($aDataRequest['log_id'], ['completed_at' => date('Y-m-d H:i:s')]);
        echo "Zip file - Finish";
        exit();
    }
    
    protected function validateParam($aParam)
    {
        $checkParam = true;
        if ( $aParam['company_id'] < 1 ) $checkParam = false;
        if ( $aParam['log_id'] < 1 ) $checkParam = false;
        if ( empty($aParam['signature']) ) $checkParam = false;
        
        if ( $checkParam == false ) {
            $sMessage = '100 - Thông tin không hợp lệ, vui lòng kiểm tra lại';   
            echo $sMessage;
            exit();
        }
    }
    
    protected function checkSignature($aParam)
    {
        $sSignature = $aParam['company_id'] .'ECard'. $aParam['log_id'];
        $sSignature = hash_hmac("sha256", $sSignature, $this->secret_key);
        
        //echo $sSignature;
        
        if ( $aParam['signature'] != $sSignature ) {
            $sMessage = '99 - Signature không đúng';
            echo $sMessage;
            exit();
        }
    }
}

