<?php

namespace Application\Service;

use Laminas\Mail\Message;
use Laminas\Mail\Transport\Smtp as SmtpTransport;
use Laminas\Mail\Transport\SmtpOptions;
use Laminas\Mime\Message as MimeMessage;
use Laminas\Mime\Part as MimePart;
use Laminas\Validator\EmailAddress;

class SendMailer
{
    protected $title = '';
    protected $mailTo = '';
    protected $bodyTemplate = '';

    public function setTitle($title)
    {
        $title = mb_convert_encoding($title, 'UTF-8', mb_detect_encoding($title, 'UTF-8', true));
        $this->title = $title;
    }
    
    public function getTitle()
    {
        return $this->title;
    }
    
    public function setMailTo($sMailTo)
    {
        $this->mailTo = $sMailTo;
    }
    
    public function getMailTo()
    {
        return $this->mailTo;
    }
    
    public function setBody($sMessage)
    {
        $sMessage = mb_convert_encoding($sMessage, 'UTF-8', mb_detect_encoding($sMessage, 'UTF-8', true));
        $this->bodyTemplate = $sMessage;
    }
    
    public function getBody()
    {
        return $this->bodyTemplate;
    }

    public function send()
    {
        $sEmailTo = $this->getMailTo();
        $oValidator = new EmailAddress();

        if ( $oValidator->isValid($sEmailTo) ) {

            $oMessage = new Message();
            $oMessage->getHeaders()->setEncoding('UTF-8');
            $oMessage->addTo($sEmailTo);
            $oMessage->addFrom(getenv('MAIL_FROM_ADDRESS'), getenv('MAIL_FROM_NAME'));
            $oMessage->setSubject($this->getTitle());

            try {
                $oSmtpTransport = new SmtpTransport();
                $oSmtpOptions   = new SmtpOptions(array(
                    'host'              => getenv('SMTP_HOST'),
                    'connection_class'  => 'login',
                    'connection_config' => array(
                        'username'  => getenv('SMTP_USERNAME'),
                        'password'  => getenv('SMTP_PASSWORD'),
                        'ssl'       => 'tls',
                    ),
                    'port' => (int) getenv('SMTP_PORT'),
                ));

                $html = new MimePart($this->getBody());
                $html->type = "text/html";

                $body = new MimeMessage();
                $body->addPart($html);

                $oMessage->setBody($body);

                $oSmtpTransport->setOptions($oSmtpOptions);
                $oSmtpTransport->send($oMessage);
            }
            catch (\Exception $e) {
                echo 'Message: ' . $e->getMessage();
            }

        }
    }

    /*
    public function send()
    {
        $oMessage = new Message();
        $oMessage->getHeaders()->setEncoding('UTF-8');
        $oMessage->addTo($this->getMailTo());
        $oMessage->addFrom(getenv('MAIL_FROM_ADDRESS'), getenv('MAIL_FROM_NAME'));
        $oMessage->setSubject('Thông tin Thẻ');

        try {
            $oSmtpTransport = new SmtpTransport();
            $oSmtpOptions   = new SmtpOptions(array(
                'host'              => getenv('SMTP_HOST'),
                'connection_class'  => 'login',
                'connection_config' => array(
                    'username'  => getenv('SMTP_USERNAME'),
                    'password'  => getenv('SMTP_PASSWORD'),
                    'ssl'       => 'tls',
                ),
                'port' => (int) getenv('SMTP_PORT'),
            ));

            $html = new MimePart($this->getBody());
            $html->type = "text/html";

            $body = new MimeMessage();
            $body->addPart($html);

            $oMessage->setBody($body);

            $oSmtpTransport->setOptions($oSmtpOptions);
            $oSmtpTransport->send($oMessage);
        } catch (\Exception $e) {
            echo 'Message: ' . $e->getMessage();
        }
    }
    */

    public function sendFromPortal()
    {
        $sEmailTo = $this->getMailTo();
        $oValidator = new EmailAddress();

        if ( $oValidator->isValid($sEmailTo) ) {

            $oMessage = new Message();
            $oMessage->getHeaders()->setEncoding('UTF-8');
            $oMessage->addTo($sEmailTo);
            $oMessage->addFrom(getenv('MAIL_FROM_ADDRESS'), getenv('MAIL_FROM_NAME'));
            $oMessage->setSubject($this->getTitle());
            try {
                $oSmtpTransport = new SmtpTransport();
                $oSmtpOptions   = new SmtpOptions(array(
                    'host'              => getenv('SMTP_HOST'),
                    'connection_class'  => 'login',
                    'connection_config' => array(
                        'username'  => getenv('SMTP_USERNAME'),
                        'password'  => getenv('SMTP_PASSWORD'),
                        'ssl'       => 'tls',
                    ),
                    'port' => (int) getenv('SMTP_PORT'),
                ));

                $html = new MimePart($this->getBody());
                $html->type = "text/html";

                $body = new MimeMessage();
                $body->addPart($html);

                $oMessage->setBody($body);

                $oSmtpTransport->setOptions($oSmtpOptions);
                $oSmtpTransport->send($oMessage);
            }
            catch (\Exception $e) {
                return 'Message: ' . $e->getMessage();
            }
        }
        return null;
    }


}
