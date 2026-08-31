-- Ortho Encounter 2.0 pre-install configuration checkpoint
-- Generated: 2026-09-01T06:43:52+08:00
-- Target form: LBFortho2; target lists: ortho2_%
/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.9-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: openemr
-- ------------------------------------------------------
-- Server version	10.11.9-MariaDB-ubu2204

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `layout_group_properties`
--
-- WHERE:  grp_form_id='LBFortho2'

LOCK TABLES `layout_group_properties` WRITE;
/*!40000 ALTER TABLE `layout_group_properties` DISABLE KEYS */;
INSERT INTO `layout_group_properties` VALUES
('LBFortho2','','Ortho Encounter 2.0','','Clinical',5,1,0,4,12,'medical_problem','',0,1,0,1,'','','','2026-08-31 14:44:16'),
('LBFortho2','1','History','','',0,1,0,0,0,'','',0,1,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','2','Procedures','','',0,1,0,0,0,'','',0,1,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','3','Findings','','',0,1,0,0,0,'','',0,1,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','4','Ortho Diagnosis','','',0,1,0,0,0,'','',0,1,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','5','Notes','','',0,1,0,0,0,'','',0,1,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','6','Med Cert Template','','',0,1,0,0,0,'','',0,0,0,0,'','','','2026-08-31 14:44:16'),
('LBFortho2','7','OR tech Template','','',0,1,0,0,0,'','',0,0,0,0,'','','','2026-08-31 14:44:16');
/*!40000 ALTER TABLE `layout_group_properties` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-31 22:43:52
/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.9-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: openemr
-- ------------------------------------------------------
-- Server version	10.11.9-MariaDB-ubu2204

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `layout_options`
--
-- WHERE:  form_id='LBFortho2'

LOCK TABLES `layout_options` WRITE;
/*!40000 ALTER TABLE `layout_options` DISABLE KEYS */;
INSERT INTO `layout_options` VALUES
('LBFortho2','addDx1','4','Add Dx',20,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','','',''),
('LBFortho2','addDx2','4','Add Dx',40,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','addDx3','4','Add Dx',60,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx2\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','addDx4','4','Add Dx',80,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','additionalSx1','2','Add Procedure',23,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','','',''),
('LBFortho2','additionalSX2','2','Add Procedure',37,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','additionalSX3','2','Add Procedure',49,21,1,1,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','alcoholIntake','1','Under the influence of alcohol?',80,27,0,20,0,'yesno',1,3,'','','',0,'','F','','',''),
('LBFortho2','assist','7','Assist',70,26,1,10,0,'Surgeons',1,6,'','[\"C\"]','',0,'','F',NULL,NULL,''),
('LBFortho2','DaysPostInjury','1','',75,4,0,0,0,'',1,3,'','[\"B\"]','Post injury',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:8:\"HxTrauma\";s:6:\"itemid\";N;s:8:\"operator\";s:2:\"eq\";s:5:\"value\";s:1:\"0\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','DOI','1','DOI',50,4,1,0,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:8:\"HxTrauma\";s:6:\"itemid\";N;s:8:\"operator\";s:2:\"ne\";s:5:\"value\";s:3:\"YES\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','HPI','1','HPI',70,3,1,40,0,'',1,3,'','[\"P\"]','',10,'','F','','',''),
('LBFortho2','HxTrauma','1','History of Trauma?',30,27,1,20,0,'yesno',1,6,'','[\"P\"]','',0,'','F','','',''),
('LBFortho2','labsXrays','3','Labs/Xrays',20,3,1,40,0,'',1,6,'','[\"P\"]','',10,'','F','','',''),
('LBFortho2','loc','1','LOC',90,21,0,20,0,'',1,3,'','','',0,'','F','','',''),
('LBFortho2','NOI','1','NOI',40,2,1,30,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:8:\"HxTrauma\";s:6:\"itemid\";N;s:8:\"operator\";s:2:\"ne\";s:5:\"value\";s:3:\"YES\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','onset_date','1','Date of Onset',20,4,1,0,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:8:\"HxTrauma\";s:6:\"itemid\";N;s:8:\"operator\";s:2:\"eq\";s:5:\"value\";s:3:\"YES\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','orthoDx1','4','Diagnosis',10,3,1,60,0,'',1,3,'','[\"P\"]','',2,'','F','','',''),
('LBFortho2','orthoDx2','4','Diagnosis',30,3,1,60,0,'',1,3,'','[\"P\"]','',2,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','orthoDx3','4','Diagnosis',50,3,1,60,0,'',1,3,'','[\"P\"]','',2,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx2\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','orthoDx4','4','Diagnosis',70,3,1,60,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','orthoDx5','4','Diagnosis',90,3,1,60,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:6:\"addDx3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','phyExam','3','PE',10,3,1,40,0,'',1,6,'','[\"P\"]','',10,'','F','','',''),
('LBFortho2','POI','1','POI',60,2,1,20,0,'',1,3,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:8:\"HxTrauma\";s:6:\"itemid\";N;s:8:\"operator\";s:2:\"ne\";s:5:\"value\";s:3:\"YES\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','reason','1','Reason for Visit',10,2,1,20,0,'',1,3,'','','',0,'','V','','',''),
('LBFortho2','Remarks','6','remarks',10,3,1,40,0,'',1,3,'','[\"P\"]','',10,'','F','','',''),
('LBFortho2','surgeon','7','Surgeon',60,26,1,10,0,'',1,6,'','','',0,'','F',NULL,NULL,''),
('LBFortho2','sxDuration','1','Duration of Symptoms ',25,2,1,20,0,'',0,0,'','[\"P\"]','',0,'','F','','',''),
('LBFortho2','template1stCaseRate','7','1st Case Rate:',40,15,1,10,0,'',1,6,'','','',0,'','F','','',''),
('LBFortho2','template2ndCaseRate','7','2nd Case Rate: ',50,15,1,10,0,'',1,6,'','','',0,'','F','','',''),
('LBFortho2','templateAnes','7','Anethesiologist',10,26,1,10,0,'Anesthesiologists',1,6,'','[\"C\"]','',0,'','F','','',''),
('LBFortho2','templateCircu','7','Circulating nurse',30,26,1,10,0,'Nurses',1,6,'','[\"C\"]','',0,'','F','','',''),
('LBFortho2','templateScrub','7','Scrub Nurse',20,26,1,10,0,'Nurses',1,6,'','[\"C\"]','',0,'','F','','',''),
('LBFortho2','TxPlan','5','Plan',10,3,1,40,0,'',1,3,'','[\"P\"]','',10,'','F','','',''),
('LBFortho2','vSX1','2','Surgery done',10,3,1,50,0,'',1,6,'','[\"P\"]','',2,'','F','','',''),
('LBFortho2','vSX2','2','Surgery Done',25,3,1,50,0,'',1,6,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSX3','2','Surgery done',40,3,1,50,0,'',1,6,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX2\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSX4','2','Surgery Done',52,3,1,50,0,'',1,6,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxDate1','2','Date of Surgery',20,4,1,0,255,'',1,3,'','[\"B\",\"P\"]','Post op',0,'','F','','',''),
('LBFortho2','vSxDate2','2','Date of Surgery',35,4,1,0,0,'',1,3,'','[\"B\",\"P\"]','Post op',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxDate3','2','Date of Surgery',46,4,1,0,0,'',1,3,'','[\"B\",\"P\"]','Post op',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX2\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxDate4','2','Surgery Done',60,4,1,0,0,'',1,3,'','[\"B\",\"P\"]','Post op',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxhosp1','2','Hosp',15,35,1,0,0,'',0,0,'','[\"P\"]','',0,'','F','','',''),
('LBFortho2','vSxhosp2','2','Hosp',30,35,1,0,0,'',0,0,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSx1\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxhosp3','2','Hosp',43,35,1,0,0,'',0,0,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX2\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','',''),
('LBFortho2','vSxhosp4','2','Hosp',55,35,1,0,0,'',0,0,'','[\"P\"]','',0,'','F','a:2:{s:6:\"action\";s:4:\"skip\";i:0;a:5:{s:2:\"id\";s:13:\"additionalSX3\";s:6:\"itemid\";s:0:\"\";s:8:\"operator\";s:2:\"ns\";s:5:\"value\";s:0:\"\";s:5:\"andor\";s:0:\"\";}}','','');
/*!40000 ALTER TABLE `layout_options` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-31 22:43:52
/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.9-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: openemr
-- ------------------------------------------------------
-- Server version	10.11.9-MariaDB-ubu2204

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `list_options`
--
-- WHERE:  list_id LIKE 'ortho2_%'

LOCK TABLES `list_options` WRITE;
/*!40000 ALTER TABLE `list_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `list_options` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-08-31 22:43:52
