<?php
namespace Report\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Report\Model\CardPartnerReport;
use Report\Model\CPStatementReport;
use Report\Model\CardPayTransReport;
use Report\Export\DownloadStatementExport;

class DownloadStatementController extends AbstractActionController
{
    private $cardPartnerReport;
    private $cpStatementReport;
    private $cardPayTranReport;
    
    private $statement_date = '2022-09-26'; // 2022-03-30, 2022-09-26   date('Y-m-26');
    private $year           = 2022;
    private $month          = 9;
    
    public function __construct(CardPartnerReport $cardPartnerReport, CPStatementReport $cpStatementReport, CardPayTransReport $cardPayTranReport)
    {
        $this->cardPartnerReport             = $cardPartnerReport;
        $this->cpStatementReport             = $cpStatementReport;
        $this->cardPayTranReport             = $cardPayTranReport;
        
        $this->statement_date = date('Y-m-26');
        $oDateTime      = new \Datetime($this->statement_date);
        $this->year     = (int)$oDateTime->format('Y');
        $this->month    = (int)$oDateTime->format('m');
    }
    
    public function indexAction()
    {
        $iStatementId   = (int)$this->params()->fromQuery('statement_id', 0);
        $iAgencyId      = (int)$this->params()->fromQuery('agency_id', 0);
        $infoAccount    = $this->CurrentAccount();
        $infoStatement  = $this->cpStatementReport->getData($iStatementId);
        
   
        $sFileName = '';
        if ( !empty($infoStatement['statement_date']) ) {
            $oStatementDateTime = new \DateTime($infoStatement['statement_date']);
            $sZipFile = '/data-file/sao-ke';
            $sZipFile = $sZipFile .'/'. (int)$oStatementDateTime->format('Y');
            $sZipFile = $sZipFile .'/'. (int)$oStatementDateTime->format('m');
            
            $sFolderAgency = $oStatementDateTime->format('Ymd');
            
            if ( $infoAccount->super_admin == 1 && $iAgencyId > 0 ) {
                $infoAgencyTest = $this->CommonFunction()->getInfoAgency($iAgencyId);
                $oAgencyDateTime = new \Datetime($infoAgencyTest->create_date);
                $iAgencyCreatedAt = $oAgencyDateTime->getTimestamp();
                $sFolderAgency = $sFolderAgency . $infoAgencyTest->id . $iAgencyCreatedAt .'.zip';
            }
            else {
                $oAgencyDateTime = new \Datetime($infoAccount->create_date);
                $iAgencyCreatedAt = $oAgencyDateTime->getTimestamp();
                $sFolderAgency = $sFolderAgency . $infoAccount->id . $iAgencyCreatedAt .'.zip';
            }
            
            $sZipFile = $sZipFile .'/'. $sFolderAgency;
            
            if ( !empty($sZipFile) && file_exists($_SERVER['DOCUMENT_ROOT'] . $sZipFile) ) {
                
                $sProtocol = strpos(strtolower($_SERVER['SERVER_PROTOCOL']), 'https') === FALSE ? 'http' : 'https';
                $sDomainLink = $sProtocol . '://' . $_SERVER['HTTP_HOST'];
                $sFileName = $_SERVER['DOCUMENT_ROOT'] . $sZipFile;
                
            }
        }
        
        
        if ( !empty($sFileName) ) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="'.basename($sFileName).'"');
            header('Content-Length: ' . filesize($sFileName));
            header('Pragma: public');
            
            //Clear system output buffer
            flush();
            
            //Read the size of the file
            readfile($sFileName, true);
        }
        else {
            echo "Không tìm file";
        }
        
       
        /* 
        $sDirectory = $_SERVER['DOCUMENT_ROOT'];
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . 'data-file';
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . 'sao-ke';
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . $this->year;
        $sDirectory = $sDirectory . DIRECTORY_SEPARATOR . $this->month;
        
        if ( is_dir($sDirectory) === true ) {
            $aScan = scandir($sDirectory);
            echo "<pre>";
            print_r($aScan);
            echo "</pre>";
        }
        */
        
        exit();
    }
    
    public function saveFileAction()
    {
        /*
        $infoAccount = $this->CurrentAccount();
        if ( $infoAccount->id == 1 ) {
            $aFilter = [
                'company_id'        => $infoAccount->company_id,
                'statement_date'    => $this->statement_date, 
                'limit'             => 400,
                'offset'            => 0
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
        }
        
        echo "Save file - Finish";
        exit();
        */
    }
    
    public function zipFileAction()
    {
        /*
        $infoAccount = $this->CurrentAccount();
        if ( $infoAccount->id == 1 ) {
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
            
        }
        
        echo "Zip file - Finish";
        exit();
        */
    }
}

