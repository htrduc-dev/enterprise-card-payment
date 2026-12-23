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
}

