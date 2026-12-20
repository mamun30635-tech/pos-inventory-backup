-- SCHEMA ONLY (CREATE TABLE) from old_pos_20260925.sql — no live rows.
-- Private migration dump stays out of the installer ZIP.

CREATE TABLE `accounts` (
  `AcId` smallint(5) UNSIGNED NOT NULL,
  `AcName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `AcOpenBal` decimal(12,2) UNSIGNED NOT NULL,
  `AcDefault` tinyint(1) NOT NULL,
  `AcStatus` tinyint(1) UNSIGNED NOT NULL,
  `AcMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `acc_tra` (
  `AtId` int(11) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `AtRefNo` varchar(30) NOT NULL,
  `AtDate` date NOT NULL,
  `AtVoucher` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `AtPayAcId` smallint(5) UNSIGNED NOT NULL,
  `AtRecAcId` smallint(5) UNSIGNED NOT NULL,
  `AtAmount` int(11) UNSIGNED NOT NULL,
  `AtDesc` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `AtStatus` tinyint(1) NOT NULL,
  `AtMoment` datetime NOT NULL,
  `AtUserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `bank_info` (
  `BiId` smallint(5) NOT NULL,
  `BnId` tinyint(3) UNSIGNED NOT NULL,
  `BiAccName` varchar(100) NOT NULL,
  `BiAccNo` varchar(100) NOT NULL,
  `BiCard` tinyint(1) UNSIGNED NOT NULL COMMENT '1=Show Sale',
  `BiStatus` tinyint(1) UNSIGNED NOT NULL,
  `BiMoment` datetime NOT NULL,
  `UserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `bank_name` (
  `BnId` tinyint(3) UNSIGNED NOT NULL,
  `BnName` varchar(100) NOT NULL,
  `BnShort` varchar(100) NOT NULL,
  `BnMbank` varchar(100) NOT NULL,
  `BnStatus` tinyint(1) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `brand` (
  `BraId` int(11) UNSIGNED NOT NULL,
  `BraName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `BraStatus` tinyint(1) UNSIGNED NOT NULL,
  `BraMoment` datetime NOT NULL,
  `UserId` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `cdr_call` (
  `CcId` int(11) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL,
  `CcAction` tinyint(1) UNSIGNED NOT NULL,
  `CcMoment` datetime NOT NULL,
  `CcUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `company` (
  `ComId` smallint(5) UNSIGNED NOT NULL,
  `ComName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ComConPerson` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ComMobile` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ComTelephone` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ComAddress` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `ComDue` decimal(18,2) NOT NULL,
  `ComStatus` tinyint(1) UNSIGNED NOT NULL,
  `ComMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `com_bra_due` (
  `CbdId` smallint(5) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `ComId` smallint(5) UNSIGNED NOT NULL,
  `CbdIniDue` decimal(10,2) UNSIGNED NOT NULL,
  `CbdDue` decimal(18,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `countdown` (
  `CdId` tinyint(1) UNSIGNED NOT NULL,
  `CdHead` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CdHeaColor` varchar(50) NOT NULL,
  `CdTime` datetime NOT NULL,
  `CdColor` varchar(50) NOT NULL,
  `CdExpText` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CdExpColor` varchar(50) NOT NULL,
  `CdStatus` tinyint(1) UNSIGNED NOT NULL,
  `CdMoment` datetime NOT NULL,
  `CdUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `cusdue_collect` (
  `CdcId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL,
  `CdcPayTyp` smallint(5) UNSIGNED NOT NULL,
  `CdcAmount` decimal(12,2) UNSIGNED NOT NULL,
  `CdcDiscount` decimal(10,2) UNSIGNED NOT NULL,
  `CdcDate` date NOT NULL,
  `CdcNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CdcType` tinyint(1) UNSIGNED NOT NULL,
  `CdcStatus` tinyint(1) UNSIGNED NOT NULL,
  `CdcMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `cusdue_pay` (
  `CdpId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL,
  `CdpAmount` decimal(12,2) UNSIGNED NOT NULL,
  `CdpDate` date NOT NULL,
  `CdpNote` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CdpStatus` tinyint(1) UNSIGNED NOT NULL COMMENT '1=Pending, 2=Done, 3=Cancel',
  `CdpMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `customer` (
  `CusId` int(11) UNSIGNED NOT NULL,
  `CusIdCode` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CusName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CusMobile` varchar(15) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CusEmail` varchar(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `CusAddress` varchar(250) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CgrpId` smallint(5) UNSIGNED NOT NULL,
  `CusGName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CusGMobile` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CusNote` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CaId` smallint(5) UNSIGNED NOT NULL,
  `CusDue` decimal(12,2) NOT NULL,
  `CusPic` varchar(50) NOT NULL,
  `CusPdf` varchar(50) NOT NULL,
  `CusStatus` tinyint(2) UNSIGNED NOT NULL,
  `CusMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `customer_area` (
  `CaId` bigint(20) UNSIGNED NOT NULL,
  `CaName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CaDescription` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CaStatus` tinyint(1) UNSIGNED NOT NULL,
  `CaMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `customer_group` (
  `CgrpId` bigint(20) UNSIGNED NOT NULL,
  `CgrpName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CgrpDescription` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `CgrpStatus` tinyint(1) UNSIGNED NOT NULL,
  `CgrpMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `cus_bra_due` (
  `CubdId` smallint(5) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL,
  `CubdIniDue` decimal(10,2) NOT NULL,
  `CubdDue` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `cus_pur_due` (
  `CpdId` smallint(5) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL,
  `CpdIniDue` decimal(10,2) UNSIGNED NOT NULL,
  `CpdDue` decimal(12,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `damage` (
  `DaId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `DaRef` varchar(30) NOT NULL,
  `DaDate` date NOT NULL,
  `DaTotal` decimal(10,2) UNSIGNED NOT NULL,
  `DaNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `DaStatus` tinyint(1) UNSIGNED NOT NULL,
  `DaMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `damage_item` (
  `DiId` bigint(20) UNSIGNED NOT NULL,
  `DaId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `DiCost` decimal(8,2) UNSIGNED NOT NULL,
  `DiQty` smallint(5) UNSIGNED NOT NULL,
  `DiTotal` decimal(10,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `day_closing` (
  `DcId` int(11) UNSIGNED NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL,
  `DcIncome` decimal(12,2) UNSIGNED NOT NULL,
  `DcExpense` decimal(12,2) UNSIGNED NOT NULL,
  `DcCash` decimal(12,2) NOT NULL,
  `DcNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `DcStatus` tinyint(1) UNSIGNED NOT NULL,
  `DcMoment` datetime NOT NULL,
  `DcUserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `delete_restore` (
  `DrId` bigint(20) UNSIGNED NOT NULL,
  `DrTypId` bigint(20) UNSIGNED NOT NULL,
  `DrOldCat` tinyint(1) UNSIGNED NOT NULL,
  `DrCat` tinyint(1) UNSIGNED NOT NULL,
  `DrType` tinyint(2) UNSIGNED NOT NULL,
  `DrAmount` decimal(12,2) UNSIGNED NOT NULL,
  `DrMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `edit_update` (
  `EuId` bigint(20) UNSIGNED NOT NULL,
  `EuTypId` bigint(20) UNSIGNED NOT NULL,
  `EuType` tinyint(1) UNSIGNED NOT NULL COMMENT '1=Sale,2=Purchase,3=Expense, 4=Salary, 5=DueColl, 6=DuePay',
  `EuOrgAmo` decimal(12,2) UNSIGNED NOT NULL,
  `EuNewAmo` decimal(12,2) UNSIGNED NOT NULL,
  `EuOrgCash` decimal(10,2) UNSIGNED NOT NULL,
  `EuNewCash` decimal(10,2) UNSIGNED NOT NULL,
  `EuAdjAmo` decimal(12,2) NOT NULL,
  `EuMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `emp_cancel` (
  `EcId` bigint(20) UNSIGNED NOT NULL,
  `EiId` bigint(20) UNSIGNED NOT NULL,
  `EcDate` date NOT NULL,
  `EcReason` varchar(500) NOT NULL,
  `EcMoment` datetime NOT NULL,
  `UserId` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `emp_info` (
  `EiId` bigint(20) UNSIGNED NOT NULL,
  `EiEmpId` varchar(100) NOT NULL,
  `EiFullName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EiPreAddress` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EiPerAddress` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EiMobNo` varchar(25) NOT NULL,
  `EiTelNo` varchar(25) NOT NULL,
  `EiEmail` varchar(50) NOT NULL,
  `EiNationality` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EiNationalId` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EiDOB` date NOT NULL,
  `EiGender` tinyint(1) UNSIGNED NOT NULL,
  `EiReligion` tinyint(2) UNSIGNED NOT NULL,
  `EiMariSta` tinyint(2) UNSIGNED NOT NULL,
  `EiBloodGro` tinyint(2) UNSIGNED NOT NULL,
  `EiPicture` varchar(30) NOT NULL,
  `EiFaName` varchar(100) NOT NULL,
  `EiFaOccu` tinyint(2) UNSIGNED NOT NULL,
  `EiMoName` varchar(100) NOT NULL,
  `EiMoOccu` tinyint(2) UNSIGNED NOT NULL,
  `EiStatus` tinyint(1) UNSIGNED NOT NULL,
  `EiMoment` datetime NOT NULL,
  `UserId` bigint(20) UNSIGNED NOT NULL,
  `EiUpMom` datetime NOT NULL,
  `UpUserId` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `emp_officeinfo` (
  `EoiId` bigint(20) UNSIGNED NOT NULL,
  `EiId` bigint(20) UNSIGNED NOT NULL,
  `EoiDesignation` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EoiDepartment` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EoiJoinDate` date NOT NULL,
  `EoiBasicSalary` int(11) UNSIGNED NOT NULL,
  `EoiNote` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `emp_salary` (
  `EsId` bigint(20) UNSIGNED NOT NULL,
  `EiId` bigint(20) UNSIGNED NOT NULL,
  `EsTaka` int(11) NOT NULL,
  `EsDate` date NOT NULL,
  `AcId` smallint(5) UNSIGNED NOT NULL,
  `EsNote` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EsStatus` tinyint(1) UNSIGNED NOT NULL,
  `EsMoment` datetime NOT NULL,
  `EsUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `expense_approve` (
  `EaId` bigint(20) UNSIGNED NOT NULL,
  `ExpTotId` bigint(20) UNSIGNED NOT NULL,
  `EaStatus` tinyint(1) UNSIGNED NOT NULL,
  `EaMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `expense_common` (
  `ExpComId` int(11) UNSIGNED NOT NULL,
  `ExpTotId` int(11) UNSIGNED NOT NULL,
  `ExpHeadId` smallint(5) UNSIGNED NOT NULL,
  `EcAmount` decimal(12,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `expense_head` (
  `ExpHeadId` smallint(5) UNSIGNED NOT NULL,
  `EhName` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EhStatus` tinyint(1) UNSIGNED NOT NULL,
  `EhMoment` datetime NOT NULL,
  `UserId` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `expense_others` (
  `ExpOthId` int(11) UNSIGNED NOT NULL,
  `ExpTotId` int(11) UNSIGNED NOT NULL,
  `EoHead` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EoAmount` decimal(12,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `expense_total` (
  `ExpTotId` int(11) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `EtRefNo` varchar(30) NOT NULL,
  `EtDate` date NOT NULL,
  `EtVoucher` varchar(50) NOT NULL,
  `EtTotal` decimal(12,2) NOT NULL,
  `EtPayTyp` smallint(5) UNSIGNED NOT NULL,
  `EtType` tinyint(1) UNSIGNED NOT NULL,
  `EtDesc` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `EtStatus` tinyint(1) NOT NULL,
  `EtMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `header_color` (
  `HcId` tinyint(1) UNSIGNED NOT NULL,
  `HcHeaColor` varchar(50) NOT NULL,
  `HcMoment` datetime NOT NULL,
  `HcUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `mbanking_info` (
  `MiId` smallint(5) NOT NULL,
  `BnId` tinyint(3) UNSIGNED NOT NULL,
  `MiAccName` varchar(100) NOT NULL,
  `MiAccNo` varchar(100) NOT NULL,
  `MiStatus` tinyint(1) UNSIGNED NOT NULL,
  `MiMoment` datetime NOT NULL,
  `UserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `note` (
  `NtId` int(11) UNSIGNED NOT NULL,
  `NtSubject` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `NtDetails` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `NtDate` date NOT NULL,
  `NtStatus` tinyint(1) UNSIGNED NOT NULL,
  `NtMoment` datetime NOT NULL,
  `UserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `password_reset` (
  `PrId` int(11) UNSIGNED NOT NULL,
  `PrMobile` varchar(20) NOT NULL,
  `PrOtp` varchar(6) NOT NULL,
  `PrStatus` tinyint(1) NOT NULL DEFAULT 1,
  `PrCreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `PrExpiresAt` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product` (
  `ProId` int(11) UNSIGNED NOT NULL,
  `ProCode` varchar(50) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `ProName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `ProTypId` tinyint(3) UNSIGNED NOT NULL,
  `PstId` int(11) UNSIGNED NOT NULL,
  `BraId` tinyint(11) UNSIGNED NOT NULL,
  `ProDescription` varchar(500) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `PuId` tinyint(2) UNSIGNED NOT NULL,
  `ProCost` decimal(8,2) UNSIGNED NOT NULL,
  `ProRetMRP` decimal(8,2) UNSIGNED NOT NULL,
  `ProRetPer` decimal(5,2) UNSIGNED NOT NULL,
  `ProWhoMRP` decimal(8,2) UNSIGNED NOT NULL,
  `ProWhoPer` decimal(5,2) UNSIGNED NOT NULL,
  `ProWarranty` mediumint(8) UNSIGNED NOT NULL,
  `ProWarrType` tinyint(1) NOT NULL COMMENT '1=Days, 2=Months, 3=Years, 4=LifeTime',
  `ProStatus` tinyint(1) UNSIGNED NOT NULL,
  `ProMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `product_subtype` (
  `PstId` int(11) UNSIGNED NOT NULL,
  `ProTypId` int(11) UNSIGNED NOT NULL,
  `PstName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `PstStatus` tinyint(1) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `product_type` (
  `ProTypId` int(11) UNSIGNED NOT NULL,
  `ProTypName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `ProTypStatus` tinyint(1) UNSIGNED NOT NULL,
  `ProTypMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `pro_branch` (
  `PbId` int(11) UNSIGNED NOT NULL,
  `SinId` tinyint(2) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `RacId` smallint(5) UNSIGNED NOT NULL,
  `PbIniStock` decimal(12,2) UNSIGNED NOT NULL,
  `PbMinStock` decimal(12,2) UNSIGNED NOT NULL,
  `PbStock` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `pro_unit` (
  `PuId` tinyint(2) UNSIGNED NOT NULL,
  `PuName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `PuStatus` tinyint(1) UNSIGNED NOT NULL,
  `PuMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchase` (
  `PurId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `PurRecId` varchar(30) NOT NULL,
  `PurDate` date NOT NULL,
  `PurInvoice` varchar(30) NOT NULL,
  `PurType` tinyint(1) UNSIGNED NOT NULL,
  `PurSupId` smallint(5) UNSIGNED NOT NULL,
  `PurSubTotalTP` decimal(12,2) UNSIGNED NOT NULL,
  `PurRegDisPer` decimal(6,2) UNSIGNED NOT NULL,
  `PurRegDisAmo` decimal(10,2) UNSIGNED NOT NULL,
  `PurTotalVAT` decimal(12,2) UNSIGNED NOT NULL,
  `PurRound` decimal(3,2) UNSIGNED NOT NULL,
  `PurSpeDis` decimal(10,2) UNSIGNED NOT NULL,
  `PurNetPay` decimal(12,2) UNSIGNED NOT NULL,
  `PurCash` decimal(12,2) UNSIGNED NOT NULL,
  `PurDue` decimal(12,2) UNSIGNED NOT NULL,
  `PurPayTyp` smallint(5) UNSIGNED NOT NULL,
  `PurNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `PurStatus` tinyint(1) UNSIGNED NOT NULL,
  `PurMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchaseret_free_item` (
  `PrfiId` bigint(20) UNSIGNED NOT NULL,
  `PrId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `PrfiPieces` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchase_free_item` (
  `PfiId` bigint(20) UNSIGNED NOT NULL,
  `PurId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `PfiPieces` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchase_item` (
  `PiId` bigint(22) UNSIGNED NOT NULL,
  `PurId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `PiQty` smallint(5) UNSIGNED NOT NULL,
  `PiFreeQty` smallint(5) UNSIGNED NOT NULL,
  `PiItemTotal` decimal(10,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchase_return` (
  `PrId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `PrRecId` varchar(30) NOT NULL,
  `PrDate` date NOT NULL,
  `ComId` smallint(5) UNSIGNED NOT NULL,
  `PrSubTotal` decimal(12,2) UNSIGNED NOT NULL,
  `PrRetCharge` decimal(10,2) UNSIGNED NOT NULL,
  `PrRounding` decimal(3,2) UNSIGNED NOT NULL,
  `PrNetTotal` decimal(12,2) UNSIGNED NOT NULL,
  `PrNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `PrAcId` smallint(5) UNSIGNED NOT NULL,
  `PrStatus` tinyint(1) UNSIGNED NOT NULL,
  `PrMoment` datetime NOT NULL,
  `UserId` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purchase_ret_item` (
  `PriId` bigint(20) UNSIGNED NOT NULL,
  `PrId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `PriQty` smallint(5) UNSIGNED NOT NULL,
  `PriFreeQty` smallint(5) UNSIGNED NOT NULL,
  `PriItemTotal` decimal(12,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purret_adj` (
  `PaId` bigint(20) UNSIGNED NOT NULL,
  `PriId` bigint(20) UNSIGNED NOT NULL,
  `PaType` tinyint(1) UNSIGNED NOT NULL COMMENT '1=Taka.2=Product',
  `PaQty` decimal(8,2) UNSIGNED NOT NULL,
  `PaTotal` decimal(10,2) UNSIGNED NOT NULL,
  `PaAcId` smallint(5) UNSIGNED NOT NULL,
  `PaDate` date NOT NULL,
  `PaNote` varchar(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PaStatus` tinyint(1) UNSIGNED NOT NULL,
  `PaMoment` datetime NOT NULL,
  `PaUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `purret_approve` (
  `PaId` bigint(20) UNSIGNED NOT NULL,
  `PrId` bigint(20) UNSIGNED NOT NULL,
  `PaStatus` tinyint(1) UNSIGNED NOT NULL,
  `PaMoment` datetime NOT NULL,
  `UserId` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `rack` (
  `RacId` smallint(5) UNSIGNED NOT NULL,
  `RacName` varchar(100) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `RacStatus` tinyint(1) UNSIGNED NOT NULL,
  `RacMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale` (
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `SalInvoice` varchar(30) NOT NULL,
  `SalDate` datetime NOT NULL,
  `CusType` tinyint(1) UNSIGNED NOT NULL,
  `SalType` tinyint(1) UNSIGNED NOT NULL,
  `SalSubTotal` decimal(10,2) UNSIGNED NOT NULL,
  `SalVatPerc` decimal(6,2) UNSIGNED NOT NULL,
  `SalVatAmo` decimal(8,2) UNSIGNED NOT NULL,
  `SalRegDisPerc` decimal(6,2) UNSIGNED NOT NULL,
  `SalRegDisAmo` decimal(8,2) UNSIGNED NOT NULL,
  `SalRponding` decimal(3,2) UNSIGNED NOT NULL,
  `SalSpeDisc` decimal(8,2) UNSIGNED NOT NULL,
  `SalNetPay` decimal(10,2) UNSIGNED NOT NULL,
  `SalCash` decimal(10,2) UNSIGNED NOT NULL,
  `SalBalance` decimal(10,2) UNSIGNED NOT NULL,
  `SalDue` decimal(10,2) UNSIGNED NOT NULL,
  `SalPayTyp` smallint(5) UNSIGNED NOT NULL,
  `SalNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SalCheck` varchar(256) NOT NULL,
  `SalStatus` tinyint(2) UNSIGNED NOT NULL COMMENT '1=Complete,2=Draft,3=Pending,4=Cancel',
  `SalMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_cash` (
  `ScId` bigint(20) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `ScCash` decimal(12,2) NOT NULL,
  `ScType` tinyint(1) UNSIGNED NOT NULL COMMENT '1=Cash, 2=Card, 3=Mbanking',
  `ScName` smallint(5) UNSIGNED NOT NULL,
  `ScCard` tinyint(2) UNSIGNED NOT NULL COMMENT '1=VisaCard, 2=MasterCard'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_item` (
  `SiId` bigint(22) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `SiCost` mediumint(8) UNSIGNED NOT NULL,
  `SiMRP` decimal(8,2) UNSIGNED NOT NULL,
  `SiQty` decimal(8,2) UNSIGNED NOT NULL,
  `SiTotal` decimal(10,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_othitem` (
  `SoId` bigint(22) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `SoName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SoCost` mediumint(8) UNSIGNED NOT NULL,
  `SoMRP` decimal(8,2) UNSIGNED NOT NULL,
  `SoQty` decimal(8,2) UNSIGNED NOT NULL,
  `SoTotal` decimal(10,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_registered` (
  `SregId` bigint(20) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_retail` (
  `SrId` bigint(20) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `SrCusName` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_return` (
  `SreId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `SreInv` varchar(30) NOT NULL,
  `PreSalId` bigint(20) UNSIGNED NOT NULL,
  `NewSalId` bigint(20) UNSIGNED NOT NULL,
  `SreDate` datetime NOT NULL,
  `SreCusType` tinyint(1) UNSIGNED NOT NULL,
  `SreTotal` decimal(10,2) NOT NULL,
  `SreCharge` decimal(8,2) NOT NULL,
  `SreRound` decimal(3,2) UNSIGNED NOT NULL,
  `SreNetTotal` decimal(10,2) NOT NULL,
  `SreAcId` smallint(5) UNSIGNED NOT NULL,
  `SreStatus` tinyint(1) NOT NULL,
  `SreMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_return_item` (
  `SriId` bigint(22) UNSIGNED NOT NULL,
  `SreId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `SriMRP` decimal(8,2) UNSIGNED NOT NULL,
  `SriQty` decimal(8,2) UNSIGNED NOT NULL,
  `SriDisc` decimal(8,2) UNSIGNED NOT NULL,
  `SriTotal` decimal(10,2) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_return_registered` (
  `SrreId` bigint(20) UNSIGNED NOT NULL,
  `SreId` bigint(20) UNSIGNED NOT NULL,
  `CusId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_return_retail` (
  `SrrId` bigint(20) UNSIGNED NOT NULL,
  `SreId` bigint(20) UNSIGNED NOT NULL,
  `SrrCusName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sale_warranty` (
  `SwId` bigint(20) UNSIGNED NOT NULL,
  `SalId` bigint(20) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `SwSerial` varchar(500) NOT NULL,
  `SwPeriod` mediumint(8) UNSIGNED NOT NULL,
  `SwType` tinyint(1) UNSIGNED NOT NULL,
  `SwExpire` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `shop_info` (
  `SinId` tinyint(2) UNSIGNED NOT NULL,
  `SinName` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SinAddress` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SinMobile` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SinTelephone` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SinEmail` varchar(256) NOT NULL,
  `SinLogo` varchar(15) NOT NULL,
  `SinImg1` varchar(15) NOT NULL,
  `SinImg2` varchar(15) NOT NULL,
  `SinStatus` tinyint(1) UNSIGNED NOT NULL,
  `SinMoment` datetime NOT NULL,
  `UserId` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sms_api` (
  `SapId` bigint(11) UNSIGNED NOT NULL,
  `SapUserId` varchar(100) NOT NULL,
  `SapPassword` varchar(100) NOT NULL,
  `SapKey` varchar(256) NOT NULL,
  `SapNo` varchar(100) NOT NULL,
  `SapBrand` varchar(15) NOT NULL,
  `SapApi` tinyint(2) UNSIGNED NOT NULL,
  `SapMoment` datetime NOT NULL,
  `UserId` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `sms_format` (
  `SmfId` smallint(5) UNSIGNED NOT NULL,
  `SmfText` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SmfType` tinyint(2) UNSIGNED NOT NULL COMMENT '1=Sale,2=DueCollect,3=DueReminder,4=SelectedCustomer',
  `SmfMoment` datetime NOT NULL,
  `UserId` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `suppdue_payment` (
  `SdpId` int(11) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `SdpNo` varchar(15) NOT NULL,
  `ComId` smallint(5) UNSIGNED NOT NULL,
  `SdpType` smallint(5) UNSIGNED NOT NULL,
  `SdpAmount` decimal(12,2) UNSIGNED NOT NULL,
  `SdpDate` date NOT NULL,
  `SdpNote` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `SdpStatus` tinyint(1) UNSIGNED NOT NULL,
  `SdpMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `twofac_auth` (
  `TfaId` tinyint(1) UNSIGNED NOT NULL,
  `TfaType` tinyint(1) UNSIGNED NOT NULL,
  `TfaMobile` varchar(15) NOT NULL,
  `TfaMoment` datetime NOT NULL,
  `TfaUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `twofac_otp` (
  `TfoId` int(11) UNSIGNED NOT NULL,
  `TfoUserId` int(11) UNSIGNED NOT NULL,
  `TfoMobile` varchar(15) NOT NULL,
  `TfoCode` mediumint(8) UNSIGNED NOT NULL,
  `TfoIp` varchar(20) NOT NULL,
  `TfoStatus` tinyint(1) UNSIGNED NOT NULL,
  `TfoMoment` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `userlog_record` (
  `UrId` bigint(22) UNSIGNED NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL,
  `UrIp` varchar(20) NOT NULL,
  `UrMoment` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `user_info` (
  `UsInfoId` smallint(5) UNSIGNED NOT NULL,
  `EiId` int(11) UNSIGNED NOT NULL,
  `Password` varchar(100) NOT NULL,
  `UsType` tinyint(1) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `UsStatus` tinyint(1) UNSIGNED NOT NULL,
  `UsMoment` datetime NOT NULL,
  `UserCreatorId` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `user_live` (
  `UsInfoId` smallint(6) UNSIGNED NOT NULL,
  `LiveTime` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `vat` (
  `VatId` tinyint(1) UNSIGNED NOT NULL,
  `VatPercentage` decimal(5,2) NOT NULL,
  `VatMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `warranty_item` (
  `WiId` bigint(20) UNSIGNED NOT NULL,
  `SinId` tinyint(3) UNSIGNED NOT NULL,
  `WiSinIdd` tinyint(3) UNSIGNED NOT NULL,
  `ProId` int(11) UNSIGNED NOT NULL,
  `WiSerial` varchar(100) NOT NULL,
  `WiDelDate` date NOT NULL,
  `WiNote` text CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `WiStatus` tinyint(1) NOT NULL COMMENT '1=Pending, 2=Service, 3=Receive, 4=Delivery',
  `WiMoment` datetime NOT NULL,
  `UserId` int(11) UNSIGNED NOT NULL,
  `WiUpMoment` datetime NOT NULL,
  `WiUpUserId` int(11) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `web_impnotice` (
  `WinId` mediumint(8) UNSIGNED NOT NULL,
  `WinTitle` varchar(256) CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `WinColor` varchar(30) NOT NULL,
  `WinOrder` smallint(5) UNSIGNED NOT NULL,
  `WinMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

CREATE TABLE `web_slide` (
  `WsId` tinyint(2) UNSIGNED NOT NULL,
  `WsTitle` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `WsSubTitle` text CHARACTER SET utf8mb3 COLLATE utf8mb3_general_ci NOT NULL,
  `WsPicture` varchar(30) NOT NULL,
  `WsMoment` datetime NOT NULL,
  `UserId` smallint(5) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

