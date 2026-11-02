<?php
namespace Ud\Iqtp13db\Task;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Scheduler\Task\AbstractTask;
use TYPO3\CMS\Core\Resource\StorageRepository;

class Task extends AbstractTask {
    
     /**
      * The main method of the task. Iterates through
      * the tables and calls the cleaning function
      *
      * @return bool Returns TRUE on successful execution, FALSE on error
      */
     public function execute()
     {
         $delberatung99 = $this->deleteBeratungsstatu99();
         $del90 = $this->deleteDeleted90days();
         
         $delabschl = $this->deleteDeletedAbschluesse();
         $deldoks = $this->deleteDeletedDokumente();
         $delfks = $this->deleteDeletedFolgekontakte();
         $delhistorie = $this->deleteDeletedHistorie();
         $deloldhistorie = $this->deleteOldHistorie();
         $delfilemeta = $this->deletefilemetadata();
         $delolddokumente = $this->deleteOldDokumente();
         
         if($del90 && $delberatung99 && $delabschl && $deldoks && $delfks && $delhistorie && $delolddokumente) {             
             return true;
         } else {
             return false;
         }
     }
     
     /**
      * Executes the delete-query for beratungsstatus = 99 (abgebrochene Anmeldung)
      * Nicht abgeschlossene Anmeldungen werden nach einem Tag als deleted markiert
      *
      * @return bool
      */
     protected function deleteBeratungsstatu99() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_teilnehmer');
         $queryBuilder->getRestrictions()->removeAll();
         
         $yesterday = strtotime('-1 day');
         
         $queryBuilder->update('tx_iqtp13db_domain_model_teilnehmer')
         ->where($queryBuilder->expr()->eq('beratungsstatus', $queryBuilder->createNamedParameter('99')))
         ->andWhere($queryBuilder->expr()->lt('tstamp',$queryBuilder->createNamedParameter($yesterday, Connection::PARAM_INT)))
         ->set('deleted', 1)
         ->executeStatement();
         
         return true;
     }
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der Teilnehmer-Tabelle alle Einträge, die in der Webapp gelöscht wurden (hidden = 1) und markiere diese als deleted
      *
      * @return bool
      */
     protected function deleteDeleted90days() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_teilnehmer');
         $queryBuilder->getRestrictions()->removeAll();
         
         $date90 = strtotime('-90 day');
         
         $queryBuilder->update('tx_iqtp13db_domain_model_teilnehmer')
         ->where($queryBuilder->expr()->eq('hidden',$queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
         ->andWhere($queryBuilder->expr()->lt('tstamp',$queryBuilder->createNamedParameter($date90, Connection::PARAM_INT)))
         ->set('deleted', 1)
         ->executeStatement();
          
         return true;
     }
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der Historie-Tabelle alle Einträge, die älter als 365 Tage sind, als deleted
      *
      * @return bool
      */
     protected function deleteOldHistorie() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_historie');
         $queryBuilder->getRestrictions()->removeAll();
         
         $dateold = strtotime('-180 day');
         
         $queryBuilder->update('tx_iqtp13db_domain_model_historie')
         ->where($queryBuilder->expr()->lt('tstamp',$queryBuilder->createNamedParameter($dateold, Connection::PARAM_INT)))
         ->set('deleted', 1)
         ->executeStatement();
         
         return true;
     }
     
     /**
      * Executes a delete-query for sys_file_metadata
      *
      * @return bool
      */
     protected function deletefilemetadata() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('sys_file_metadata');
         $queryBuilder->getRestrictions()->removeAll();
         
         // DELETE Query ausführen
         $affectedRows = $queryBuilder
         ->delete('sys_file_metadata')
         ->where($queryBuilder->expr()->isNull('title'))
         ->executeStatement();
         
         return true;
     }
     
     
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der Abschlüsse-Tabelle alle Einträge, bei denen in der Webapp die zugehörigen Teilnehmer gelöscht wurden (hidden = 1) und markiere diese als deleted
      * 
      * @return bool
      */
     protected function deleteDeletedAbschluesse() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_abschluss');
         $queryBuilder->getRestrictions()->removeAll();
          
         $result = $queryBuilder->select('tx_iqtp13db_domain_model_abschluss.uid')
         ->from('tx_iqtp13db_domain_model_abschluss')
         ->leftJoin(
             'tx_iqtp13db_domain_model_abschluss',
             'tx_iqtp13db_domain_model_teilnehmer',
             't',
             $queryBuilder->expr()->eq('t.uid', $queryBuilder->quoteIdentifier('tx_iqtp13db_domain_model_abschluss.teilnehmer'))
             ) 
         ->where($queryBuilder->expr()->eq('t.deleted',$queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
         ->executeQuery();
         
         while ($row = $result->fetchAssociative()) {
             $queryBuilder->update('tx_iqtp13db_domain_model_abschluss')
             ->where($queryBuilder->expr()->eq('uid',$queryBuilder->createNamedParameter($row['uid'], Connection::PARAM_INT)))
             ->set('deleted', 1)
             ->executeStatement();
         }
         
         return true;
     }
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der Folgekontakt-Tabelle alle Einträge, bei denen in der Webapp die zugehörigen Teilnehmer gelöscht wurden (hidden = 1) und markiere diese als deleted
      *
      * @return bool
      */
     protected function deleteDeletedFolgekontakte() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_folgekontakt');
         $queryBuilder->getRestrictions()->removeAll();
         
         $result = $queryBuilder->select('tx_iqtp13db_domain_model_folgekontakt.uid')
         ->from('tx_iqtp13db_domain_model_folgekontakt')
         ->leftJoin(
             'tx_iqtp13db_domain_model_folgekontakt',
             'tx_iqtp13db_domain_model_teilnehmer',
             't',
             $queryBuilder->expr()->eq('t.uid', $queryBuilder->quoteIdentifier('tx_iqtp13db_domain_model_folgekontakt.teilnehmer'))
             )
         ->where($queryBuilder->expr()->eq('t.deleted',$queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
         ->executeQuery();
         
         while ($row = $result->fetchAssociative()) {
             $queryBuilder->update('tx_iqtp13db_domain_model_folgekontakt')
             ->where($queryBuilder->expr()->eq('uid',$queryBuilder->createNamedParameter($row['uid'], Connection::PARAM_INT)))
             ->set('deleted', 1)
             ->executeStatement();                
         }
             
         return true;
     }
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der History-Tabelle alle Einträge, bei denen in der Webapp die zugehörigen Teilnehmer gelöscht wurden (hidden = 1) und markiere diese als deleted
      *
      * @return bool
      */
     protected function deleteDeletedHistorie() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_historie');
         $queryBuilder->getRestrictions()->removeAll();
         
         $result = $queryBuilder->select('tx_iqtp13db_domain_model_historie.uid')
         ->from('tx_iqtp13db_domain_model_historie')
         ->leftJoin(
             'tx_iqtp13db_domain_model_historie',
             'tx_iqtp13db_domain_model_teilnehmer',
             't',
             $queryBuilder->expr()->eq('t.uid', $queryBuilder->quoteIdentifier('tx_iqtp13db_domain_model_historie.teilnehmer'))
             )
             ->where($queryBuilder->expr()->eq('t.deleted',$queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
             ->executeQuery();
             
             while ($row = $result->fetchAssociative()) {
                 $queryBuilder->update('tx_iqtp13db_domain_model_historie')
                 ->where($queryBuilder->expr()->eq('uid',$queryBuilder->createNamedParameter($row['uid'], Connection::PARAM_INT)))
                 ->set('deleted', 1)
                 ->executeStatement();
             }
             
             return true;
     }
     
     
     /**
      * Executes the delete-query for the deleted table
      * Markiere in der Dokumente-Tabelle alle Einträge, bei denen in der Webapp die zugehörigen Teilnehmer gelöscht wurden (hidden = 1) und markiere diese als deleted
      * Lösche dann die Ordner der Teilnehmer rekursiv, deren Dateien als deleted markiert wurden
      *
      * @return bool
      */
     protected function deleteDeletedDokumente() {
         $storages = GeneralUtility::makeInstance(StorageRepository::class)->findAll();
         
         foreach ( $storages as $s ) {
             $storageObject = $s;
             $storageRecord = $storageObject->getStorageRecord ();
             
             if ($storageRecord ['name'] == 'iqwebappdata') {
                 $storage = $s;
                 break;
             }
         }
         
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_dokument');
         $queryBuilder->getRestrictions()->removeAll();
         
         $result = $queryBuilder->select('tx_iqtp13db_domain_model_dokument.uid','tx_iqtp13db_domain_model_dokument.pfad','tx_iqtp13db_domain_model_dokument.name')
         ->from('tx_iqtp13db_domain_model_dokument')
         ->leftJoin(
             'tx_iqtp13db_domain_model_dokument',
             'tx_iqtp13db_domain_model_teilnehmer',
             't',
             $queryBuilder->expr()->eq('t.uid', $queryBuilder->quoteIdentifier('tx_iqtp13db_domain_model_dokument.teilnehmer'))
         )
         ->where($queryBuilder->expr()->eq('t.deleted',$queryBuilder->createNamedParameter(1, Connection::PARAM_INT)))
         ->executeQuery();
         
         while ($row = $result->fetchAssociative()) {
             $queryBuilder->update('tx_iqtp13db_domain_model_dokument')
             ->where($queryBuilder->expr()->eq('uid',$queryBuilder->createNamedParameter($row['uid'], Connection::PARAM_INT)))
             ->set('deleted', 1)
             ->executeStatement();
             
             if($row['pfad'] != '') {
                 $folderpath = $row['pfad'];
                 if($storage->hasFolder($folderpath)) {
                     $delfolder = $storage->getFolder($folderpath);
                     $ergfo = $storage->deleteFolder($delfolder, TRUE);                 
                 }                 
             }
         }
         
         return true;
     }    



     /**
      * Executes the delete-query for documents 
      * Markiere in der Dokumente-Tabelle alle Einträge, die älter als 1095 Tage sind, als deleted
      *
      * @return bool
      */
     protected function deleteOldDokumente() {
         $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tx_iqtp13db_domain_model_dokument');
         $queryBuilder->getRestrictions()->removeAll();
         
         $dateold = strtotime('-1095 day');
         
         $queryBuilder->update('tx_iqtp13db_domain_model_dokument')
         ->where($queryBuilder->expr()->lt('tstamp',$queryBuilder->createNamedParameter($dateold, Connection::PARAM_INT)))
         ->set('deleted', 1)
         ->executeStatement();
         
         return true;
     }
}
