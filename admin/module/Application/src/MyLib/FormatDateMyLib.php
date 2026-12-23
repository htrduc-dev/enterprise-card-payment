<?php
namespace Application\MyLib;

class FormatDateMyLib
{
    public static function filterToYDM($str, $suffix = '')
    {
        $sResult = '';
        if ( !empty($str) ) {
            $oValidatorDate = new \Laminas\Validator\Date(['format' => 'd-m-Y', 'strict' => true]);
            $isValid = $oValidatorDate->isValid($str);
            if ( $isValid ) {
                $oDateTime = new \DateTime($str);
                $sResult = $oDateTime->format('Y-m-d');
                if ( !empty($suffix) ) {
                    $sResult = $sResult ." ". $suffix;
                }
            }
            else {
                $oDateTime = new \DateTime();
                $sResult = $oDateTime->format('Y-m-d');
                if ( !empty($suffix) ) {
                    $sResult = $sResult ." ". $suffix;
                }
            }
        }
        
        return $sResult;
    }
    
    public static function filterToYDMhis($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $oValidatorDate = new \Laminas\Validator\Date(['format' => 'd-m-Y H:i:s', 'strict' => true]);
            $isValid = $oValidatorDate->isValid($str);
            if ( $isValid ) {
                $oDateTime = new \DateTime($str);
                $sResult = $oDateTime->format('Y-m-d H:i:s');
            }
            else {
                $oDateTime = new \DateTime();
                $sResult = $oDateTime->format('Y-m-d H:i:s');
            }
        }
        
        return $sResult;
    }
    
    public static function validYDMhis($str)
    {
        $sResult = '';
        if ( !empty($str) ) {
            $oValidatorDate = new \Laminas\Validator\Date(['format' => 'Y-m-d H:i:s', 'strict' => true]);
            $isValid = $oValidatorDate->isValid($str);
            if ( $isValid ) {
                $oDateTime = new \DateTime($str);
                $sResult = $oDateTime->format('Y-m-d H:i:s');
            }
            else {
                $oDateTime = new \DateTime();
                $sResult = $oDateTime->format('Y-m-d H:i:s');
            }
        }
        
        return $sResult;
    }
    
    public function diffMonth($sStart, $sEnd, $sformat = 'd-m-Y')
    {
        $iResult = -1;
        //echo $sStart ." (-) ". $sEnd . "<br>";
        if ( !empty($sStart) && !empty($sEnd) ) {
            $oValidatorStart    = new \Laminas\Validator\Date(['format' => $sformat, 'strict' => true]);
            $isValidStart       = $oValidatorStart->isValid($sStart);
            
            $oValidatorEnd      = new \Laminas\Validator\Date(['format' => $sformat, 'strict' => true]);
            $isValidEnd         = $oValidatorEnd->isValid($sEnd);
            
            //echo "<br>". $isValidStart ." (-) ". $isValidEnd;
            
            if ( $isValidStart == true && $isValidEnd == true ) {
                $oStartDate     = new \DateTime($sStart);
                $oEndDate       = new \DateTime($sEnd);
                
                $oDiff          = $oStartDate->diff($oEndDate);
                $iResult        = (int)$oDiff->format("%m");
                
                //echo "Result : ". $iResult . "<br>";
                
                //echo "Day : ". $oDiff->format("%d") . "<br>";
                //echo "Month : ". $oDiff->format("%m") . "<br>";
                //echo "Year : ". $oDiff->format("%y") . "<br>";
                
                //echo $oDiff->format("%a days");
            }
        }
        
        return $iResult;
    }
    
    public function diffDay($sStart, $sEnd, $sformat = 'd-m-Y')
    {
        $iResult = -1;
        //echo $sStart ." (-) ". $sEnd . "<br>";
        if ( !empty($sStart) && !empty($sEnd) ) {
            $oValidatorStart    = new \Laminas\Validator\Date(['format' => $sformat, 'strict' => true]);
            $isValidStart       = $oValidatorStart->isValid($sStart);
            
            $oValidatorEnd      = new \Laminas\Validator\Date(['format' => $sformat, 'strict' => true]);
            $isValidEnd         = $oValidatorEnd->isValid($sEnd);
            
            //echo "<br>". $isValidStart ." (-) ". $isValidEnd;
            
            if ( $isValidStart == true && $isValidEnd == true ) {
                $oStartDate     = new \DateTime($sStart);
                $oEndDate       = new \DateTime($sEnd);
                
                $oDiff          = $oStartDate->diff($oEndDate);
                $iResult        = (int)$oDiff->format("%a");
            }
        }
        
        return $iResult;
    }
    
}

