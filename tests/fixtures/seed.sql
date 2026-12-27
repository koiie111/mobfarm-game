-- Анонимная фикстура F-03. Пересоздать: make fixture
SET NAMES utf8mb4;
SET SESSION sql_mode='';
CREATE TABLE `Grey_Forest` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `tree_1` bigint NOT NULL,
  `tree_2` int NOT NULL,
  `tree_3` int NOT NULL,
  `tree_4` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COMMENT='Таблица питомцев @pavelgrey';

CREATE TABLE `Grey_Pet` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `id_pet` bigint NOT NULL,
  `rating` int NOT NULL,
  `water` int NOT NULL,
  `corm` int NOT NULL,
  `level` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `cubok` varchar(110) DEFAULT '0',
  `time_corm` int DEFAULT NULL,
  `time_water` int DEFAULT NULL,
  `brak` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COMMENT='Таблица питомцев @pavelgrey';

CREATE TABLE `Grey_Pet_Zags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `storona` int NOT NULL,
  `time_golos` int NOT NULL,
  `id_user` int NOT NULL,
  `golos` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COMMENT='Таблица загса питомцев @pavelgrey';

CREATE TABLE `Grey_kuznica` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `time_bronze` bigint NOT NULL,
  `time_silver` int NOT NULL,
  `time_gold` int NOT NULL,
  `gold_corm` int NOT NULL,
  `silver_corm` int NOT NULL,
  `bronze_corm` int NOT NULL,
  `time_corm_silver` int NOT NULL,
  `time_corm_gold` int NOT NULL,
  `time_corm_bronze` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COMMENT='Таблица питомцев @pavelgrey';

CREATE TABLE `admin_mod_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `id_komu` int NOT NULL,
  `type` varchar(20) NOT NULL,
  `one_value` varchar(40) NOT NULL DEFAULT '0',
  `two_value` varchar(40) NOT NULL DEFAULT '0',
  `time` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `adminka` (
  `id` int NOT NULL AUTO_INCREMENT,
  `teh` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `adminka` (`id`,`teh`) VALUES ('1','0');

CREATE TABLE `arena` (
  `id` int NOT NULL AUTO_INCREMENT,
  `lider` varchar(25) NOT NULL,
  `oponent` varchar(25) NOT NULL,
  `status` varchar(10) NOT NULL,
  `min_lvl` int NOT NULL,
  `max_lvl` int NOT NULL,
  `timer` varchar(50) NOT NULL,
  `id_lider` int NOT NULL,
  `arena1` int NOT NULL,
  `arena2` int NOT NULL,
  `arena3` int NOT NULL,
  `arena4` int NOT NULL,
  `arena5` int NOT NULL,
  `hp` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `arena_h` (
  `id` int NOT NULL AUTO_INCREMENT,
  `msg` int NOT NULL,
  `user` varchar(111) NOT NULL,
  `who` varchar(111) NOT NULL,
  `time` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `arena_wait` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usr` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `enemy` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `wait` varchar(25) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `lvl_ot` int NOT NULL,
  `lvl_do` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `chat_vopros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `vopros` varchar(1024) NOT NULL,
  `otvet` varchar(32) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('2','Сильная жара.','зной');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('3','Пояс, территория с какими-либо общими признаками.','зона');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('4','Медицинский инструмент для исследования внутренностей организма.','зонд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('5','Метеорологический воздушный шар.','зонд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('6','Крупный дикий лесной бык.','зубр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('7','Легкая рябь на водной поверхности.','зыбь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('8','Южный ветер, юг.','зюйд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('9','Поле, вспаханное с осени для посева яровых.','зябь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('10','Мысль, намерение, план.','идея');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('11','Язык части евреев.','идиш');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('12','Статуя, предмет, которому поклоняются как божеству.','идол');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('13','Сушеные ягоды винограда.','изюм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('14','Жестокий древнеиудейский царь.','ирод');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('15','Помесь лошади и осла.','ишак');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('16','Осел или мул.','ишак');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('17','Невысокая упрямая лошадь.','осел');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('18','Исторически сложившаяся группа человечества с общими наследственными признаками.','раса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('19','Буква греческого алфавита.','йота');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('20','Ледяная корка на снегу.','наст');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('21','Представитель черной расы.','негр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('22','Углубление в стене, скате горы, берега.','ниша');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('23','Число, деление на которое невозможно.','нуль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('24','В древнегреческой мифологии богиня победы.','ника');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('25','Женское имя (греч. победительница).','ника');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('26','Зазор между сопряженными поверхностями частей машин.','люфт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('27','Единица освещенности.','люкс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('28','Лучший номер в гостинице.','люкс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('29','Внутренняя часть коры липы, ивы.','лыко');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('30','Материал для плетения лаптей.','лыко');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('31','Буддийский монах.','лама');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('32','Южноамериканское вьючное животное.','лама');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('33','Южное вечнозеленое душистое растение, листья которого употребляются как специя.','лавр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('34','Стройное быстрое животное сем. оленей.','лань');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('35','Ребро чеканной монеты.','гурт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('36','Стадо домашних животных.','гурт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('37','Духовный наставник, учитель.','гуру');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('38','Туго натянутая веревка на судне, предохраняющая от падения людей за борт.','леер');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('39','Ограждение вдоль бортов судна.','леер');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('40','Край диска звезды, планеты.','лимб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('41','Кольцо с делениями для отсчета углов в угломерных инструментах.','лимб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('42','Пеньковый трос для корабельных снастей.','линь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('43','Пресноводная рыба сем. карповых с толстым слизистым телом.','линь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('44','Медоносное лиственное дерево.','липа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('45','Старинный струнный музыкальный инструмент.','лира');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('46','Созвездие Северного полушария.','лира');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('47','Денежная единица Италии, Турции.','лира');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('48','Хитрая хищница с пушистым хвостом.','лиса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('49','Венгерский композитор, дирижер, создатель нового направления в пианизме, симфонии \"Орфей\", \"Прометей\".','лист');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('50','Часть кроны дерева.','лист');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('51','Метрическая единица объема.','литр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('52','Подъемник с кабиной для перемещения грузов, людей.','лифт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('53','Неправда, обман.','ложь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('54','Высший дворянский наследственный титул в Англии.','лорд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('55','Попугай, питающийся нектаром.','лори');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('56','Самый крупный олень.','лось');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('57','Крупный олень с широкими рогами.','лось');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('58','Сохатый.','лось');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('59','Ямка с водой.','лужа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('60','Корзинка бильярдного стола.','луза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('61','Увеличительное стекло.','лупа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('62','Наружное лекарство.','мазь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('63','Состав для натирания различных участков тела.','мазь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('64','Французский художник-импрессионист, картины \"Завтрак на траве\", \"Олимпия\".','мане');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('65','Планета Солнечной системы.','марс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('66','В древнеримской мифологии бог войны.','марс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('67','Площадка на верху мачты для наблюдения над горизонтом.','марс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('68','Выдающаяся французская эстрадная певица.','пиаф');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('69','Пресная сухая лепешка у евреев.','маца');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('70','Береговой ориентир для судов.','маяк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('71','Непрозрачность воздуха из-за пыли, дыма, метели, сумерек.','мгла');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('72','Ночной сумрак.','мгла');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('73','Спортивное состязание.','матч');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('74','Ковкий химический элемент красновато-желтого цвета.','медь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('75','Граница земельных участков.','межа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('76','Основная единица длины.','метр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('77','Английская морская единица длины = 1,852 км.','миля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('78','Английская единица длины = 1,60934 км.','миля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('79','Непрочная, быстропроходящая популярность.','мода');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('80','Бабочка, вредитель вещей.','моль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('81','Единица количества вещества.','моль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('82','Французский художник-импрессионист, картина \"Кувшинки\".','моне');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('83','Английский писатель, мастер новеллы, роман \"Луна и грош\".','моэм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('84','Плотная шелковая ткань, переливающаяся на свету.','муар');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('85','В греческой мифологии одна из девяти муз, покровительница истории.','клио');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('86','Надоедливое двукрылое насекомое.','муха');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('87','Созвездие Южного полушария.','муха');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('88','Моющее средство.','мыло');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('89','Грызун, вредитель сельского хозяйства.','мышь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('90','Периферийное устройство компьютера.','мышь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('91','Нестабильная заряженная элементарная частица.','мюон');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('92','Часть туши убитого животного, употребляемая в пищу.','мясо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('93','Основной источник белка в питании человека.','мясо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('94','Душистое лекарственное растение.','мята');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('95','Выпуклая замкнутая плоская кривая без изломов.','овал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('96','Зодиакальное созвездие (март).','овен');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('97','Домашнее жвачное животное.','овца');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('98','Полевое земляное укрытие личного состава.','окоп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('99','Государство на Аравийском полуострове.','оман');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('100','Буква греческого алфавита.','бета');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('101','Областной центр, порт на реке Иртыш.','омск');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('102','Аморфный драгоценный камень.','опал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('103','Накопленные знания и навыки.','опыт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('104','Научный эксперимент.','опыт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('105','Плод в скорлупе.','орех');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('106','Роман Войнич .','овод');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('107','Двукрылое насекомое, личинки которого паразитируют в теле животных.','овод');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('108','Трудноискоренимый сорняк.','осот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('109','Крупная сорная колючая трава.','осот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('110','Способность воспринимать звуковые колебания.','слух');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('111','Прибор для коррекции зрения.','очки');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('112','Американские авиаконструкторы, братья, пионеры авиации.','райт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('113','Звание, чин.','ранг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('114','Кровососущее насекомое, паразит.','клоп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('115','Пьеса В.Маяковского .','клоп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('116','Связанные между собой плавучие предметы для перевозки грузов, людей.','плот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('117','Скрепленные между собой бревна для переправы.','плот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('118','Маршрут в один конец.','рейс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('119','Большой водный поток, текущий в русле.','река');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('120','Порода короткошерстных кроликов.','рекс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('121','Способность человека говорить.','речь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('122','Металлический оклад на иконе.','риза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('123','Темп, скорость музыки.','ритм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('124','Твердые выросты на голове копытных животных.','рога');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('125','Яровой злак.','рожь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('126','Декоративный душистый цветок с шипами на стебле.','роза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('127','Воплощенный актером образ.','роль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('128','Параллелограмм с равными сторонами.','ромб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('129','Река в Швейцарии и Франции.','рона');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('130','Конденсат на почве, траве.','роса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('131','Английские полярные исследователи, дядя и племянник.','росс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('132','Японская национальная борьба.','сумо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('133','Небольшой лесной массив лиственных деревьев.','роща');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('134','Минеральное полезное ископаемое, горная порода.','руда');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('135','Поворотное устройство машин, судов.','руль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('136','Состриженная сплошным пластом шерсть овцы.','руно');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('137','Водное позвоночное.','рыба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('138','Зодиакальное созвездие (февраль).','рыбы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('139','Способ бега лошади.','рысь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('140','Хищник с кисточками на ушах.','рысь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('141','Созвездие Северного полушария.','рысь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('142','Государство в Южной Америке.','перу');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('143','Сладкая вязкая масса с орехами.','нуга');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('144','Санитарка в лечебном учреждении.','няня');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('145','Работница по уходу за детьми.','няня');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('146','Тюремная кровать.','нары');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('147','Немецкий писатель, мыслитель и естествоиспытатель, трагедия \"Фауст\".','гете');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('148','Французский писатель, роман \"Отверженные\".','гюго');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('149','Широкие массы населения.','низы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('150','Нижняя конечность человека.','нога');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('151','Северный ветер, север.','норд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('152','Западный ветер, запад.','вест');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('153','То же, что характер.','нрав');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('154','Прием пищи в середине дня.','обед');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('155','Резкий толчок.','удар');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('156','Административно-территориальная единица в составе губернии в дореволюционной России.','уезд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('157','Чувство сильного страха.','ужас');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('158','Вечерняя еда.','ужин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('159','Часть сбруи.','узда');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('160','Постановление верховного органа власти, имеющее силу закона.','указ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('161','То же, что инъекция.','укол');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('162','Упрек, порицание.','укор');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('163','Военнослужащий легкой кавалерии в русской армии.','улан');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('164','Количество пойманной рыбы, дичи.','улов');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('165','Селение в Средней Азии и некоторых районах Сибири.','улус');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('166','Белый медведь.','умка');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('167','Учебный час в школе.','урок');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('168','Сушеные абрикосы с косточками.','урюк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('169','Ложный слух.','утка');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('170','Водоплавающая птица.','утка');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('171','Начало дня.','утро');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('172','Прибор для глаженья.','утюг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('173','Регистрация наличия чего-либо.','учет');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('174','Небольшая кадка.','ушат');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('175','В греческой мифологии царица богов, жена Зевса.','гера');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('176','У мусульман человек иной веры.','гяур');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('177','В старину налог с побежденных.','дань');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('178','Календарное время какого-либо события.','дата');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('179','Загородный участок с летним домом.','дача');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('180','Здание, сооружение для ж/д подвижного состава.','депо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('181','Заросший травой верхний слой почвы.','дерн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('182','Волокнистое растение для изготовления, веревок канатов.','джут');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('183','Укрепленная оборонительная огневая точка.','дзот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('184','Взятое взаймы.','долг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('185','Денежная единица Вьетнама.','донг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('186','Тяжелая плотная шерстяная ткань.','драп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('187','Близкий, верный товарищ.','друг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('188','Часть кривой линии.','дуга');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('189','Часть окружности.','дуга');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('190','Ствол огнестрельного оружия.','дуло');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('191','Сорт небольших груш.','дуля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('192','Мысль, размышление.','дума');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('193','Музыкальное произведение для двух исполнителей.','дуэт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('194','Старинное орудие пытки, на котором истязуемого растягивали.','дыба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('195','Бахчевая культура.','дыня');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('196','Низший служитель в православной церкви.','дьяк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('197','Английская единица длины = 2,54 см.','дюйм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('198','Английская единица длины = 1/12 фута.','дюйм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('199','Полярная морская птица с ценным пухом.','гага');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('200','Полярная утка.','гага');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('201','Выжженное место в лесу.','гарь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('202','В греческой мифологии богиня вечной юности, супруга Геракла.','геба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('203','Студенистое вещество.','гель');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('204','В западноевропейской мифологии карлик, охраняющий подземные сокровища.','гном');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('205','Старая мера аптекарского веса = 62,21 мг.','гран');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('206','Крупная хищная птица, питающаяся падалью.','гриф');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('207','Часть музыкального инструмента, над которой натянуты струны.','гриф');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('208','Сладкий разбавленный горячий напиток из рома или коньяка.','грог');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('209','Старинная медная монета в полкопейки.','грош');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('210','Очень подвижная рыбка.','вьюн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('211','Поклажа для перевозки на спине животных.','вьюк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('212','Сплетение нескольких букв в один сложный знак.','вязь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('213','Вспомогательный якорь на судне.','верп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('214','Древнегреческие счеты.','абак');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('215','Монгольский крестьянин-скотовод.','арат');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('216','Испанский гротескный живописец, гравер.','гойя');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('217','Раскраска, оформление лица.','грим');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('218','Тяжесть, тяжелый предмет.','груз');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('219','Игральная карта.','дама');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('220','Дерево с твердой древесиной сем. березовых.','граб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('221','Норвежский композитор, пианист, дирижер, сюита \"Пер Гюнт\".','григ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('222','Русский советский писатель, повесть \"Алые паруса\".','грин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('223','Действительное происшествие в прошлом.','быль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('224','Правдивая история.','быль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('225','Большие весы для тяжелых предметов.','вага');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('226','Листья папоротников.','вайя');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('227','Общее собрание горожан на Руси.','вече');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('228','Индийский струнный щипковый музыкальный инструмент из сушеной тыквы.','вина');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('229','Проступок, преступление.','вина');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('230','Карточная игра.','вист');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('231','Самая распространенная на земле жидкость.','вода');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('232','Растаявший лед.','вода');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('233','Короткий густой пушок на ткани.','ворс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('234','Материал для постройки пчелиных сот.','воск');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('235','Путешествие, поездка.','вояж');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('236','Ночная болотная птица.','выпь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('237','Небесная даль.','высь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('238','Французский композитор, опера \"Ромео и Джульетта\".','гуно');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('239','Правый приток Амударьи.','вахш');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('240','Приданое жены.','вено');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('241','Французский математик, разработчик элементарной алгебры.','виет');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('242','Приятная расслабленность.','кайф');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('243','Боевое построение пехоты четырехугольником.','каре');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('244','Столица Египта.','каир');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('245','Порт во Франции.','кале');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('246','Пресноводная рыба, одомашненный сазан.','карп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('247','Гоночный микролитражный автомобиль без кузова.','карт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('248','Спортивные матерчатые ботинки на резиновой подошве.','кеды');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('249','Образец породы из скважины при бурении.','керн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('250','Женщина, которой Пушкин посвятил \"Я помню чудное мгновенье...\".','керн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('251','Дальневосточная лососевая рыба.','кета');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('252','Ароматный и сочный тропический фрукт.','киви');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('253','Субтропический ароматный и сочный плод.','киви');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('254','Новозеландская бескрылая птица.','киви');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('255','Балка днища судна от носа до кормы.','киль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('256','Часть хвостового оперения самолета, ракеты.','киль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('257','Созвездие Южного полушария.','киль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('258','То же, что фильм.','кино');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('259','Зарытые, спрятанные сокровища.','клад');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('260','Мафиозная семья.','клан');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('261','Родовая или семейная община.','клан');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('262','Расширение юбки, брюк, пальто внизу.','клеш');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('263','Цепкое мелкое членистоногое животное.','клещ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('264','Кусок дерева, металла с сужающимся плоским концом.','клин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('265','Призыв, возглас.','клич');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('266','Торчащая прядь.','клок');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('267','Копия организма.','клон');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('268','Культурно-просветительное учреждение.','клуб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('269','Зуб, расположенный сразу за резцом.','клык');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('270','Челюсти у птиц.','клюв');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('271','Знак в начале нотной строки.','ключ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('272','Приспособление для отпирания замков.','ключ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('273','Тряпка, насильно засовываемая в рот для предупреждения крика.','кляп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('274','Насильно засунутая в рот тряпка.','кляп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('275','Большая плеть.','кнут');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('276','Наружный покров тела человека, животного.','кожа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('277','Твердое топливо.','кокс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('278','Столица Украины.','киев');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('279','Украинское название волынки.','коза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('280','Домашнее парнокопытное животное.','коза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('281','То же, что рудник.','копи');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('282','Вес чистого благородного металла в монете.','корн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('283','Сплетеные в виде жгута волосы.','коса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('284','Ручное сельскохозяйственное орудие.','коса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('285','Ручное сельскохозяйственное орудие для срезания травы.','коса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('286','Береговая отмель.','коса');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('287','Короткохвостый рак.','краб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('288','Десятиногое ракообразное животное.','краб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('289','Эмблема на форменной фуражке моряков.','краб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('290','Крупная административно-территориальная единица.','край');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('291','Обладатель несметных богатств.','крез');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('292','Наклон судна набок.','крен');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('293','Задняя часть туловища лошади.','круп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('294','Гряда холмов.','кряж');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('295','Невысокая горная цепь.','кряж');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('296','Крестная мать по отношению к родителям крестника.','кума');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('297','Река в Дагестане.','кума');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('298','Отделение в пассажирском вагоне.','купе');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('299','Направление движения, путь транспорта.','курс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('300','Биржевая цена ценных бумаг.','курс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('301','Ветвистое травянистое растение.','куст');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('302','Католический приходской священник.','кюре');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('303','Жена помещика, барина в старину на Украине, в Польше.','пани');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('304','Отец.','папа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('305','Глава католической церкви.','папа');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('306','Спор с каким-либо условием.','пари');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('307','Титул высших сановников и генералов в древней Турции.','паша');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('308','Прежнее название клоуна.','паяц');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('309','Торчащий из земли остаток спиленного дерева.','пень');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('310','Орудие для письма в старину.','перо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('311','Стреловидный лист лука, чеснока.','перо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('312','Сооружение для отопления помещения.','печь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('313','Созвездие Южного полушария.','печь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('314','Род копья.','пика');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('315','Крутое снижение самолета.','пике');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('316','Черная масть в картах.','пики');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('317','Зубчатый режущий инструмент.','пила');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('318','Декоративный яркий цветок семейства лютиковых.','пион');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('319','Нестабильная элементарная частица.','пион');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('320','Портовое причальное сооружение.','пирс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('321','14-й президент США.','пирс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('322','Непромокаемое пальто.','плащ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('323','Дорожное одеяло.','плед');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('324','Знак сложения в математике.','плюс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('325','Ткань с ворсом.','плюш');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('326','Лиановое растение.','плющ');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('327','Положение тела.','поза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('328','Безлесная равнинная территория.','поле');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('329','Участок земли под посевы.','поле');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('330','Ответственная должность.','пост');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('331','Воздержание от скоромной пищи.','пост');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('332','Место постоянного дежурства.','пост');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('333','Автор стихов.','поэт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('334','Ремень на талии.','пояс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('335','Зона на Земле с одинаковым временем.','пояс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('336','Французский физик, вместе с женой исследовавший радиоактивность.','кюри');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('337','Единица активности радиоактивных изотопов.','кюри');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('338','Тонкая ветка без листьев.','прут');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('339','Левый приток Дуная.','прут');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('340','Неуравновешенный или душевнобольной человек.','псих');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('341','Напиток из рома с приправами.','пунш');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('342','Момент приведения в движение.','пуск');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('343','Веревка, ремни, стягивающие тело пленника.','путы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('344','Густой труднопроходимый лес.','пуща');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('345','Протертая масса из фруктов, ягод или овощей.','пюре');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('346','Мелкое волнение водной поверхности.','рябь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('347','Открытое повреждение тканей тела.','рана');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('348','То же, что войско.','рать');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('349','Гитлеровская империя.','рейх');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('350','Столица Латвии.','рига');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('351','Французский композитор, балет \"Жизель\".','адан');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('352','Французская писательница, роман \"Консуэло\".','санд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('353','Мать жены.','теща');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('354','Полосатый полудрагоценный камень.','агат');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('355','Работник по уходу за коровами.','дояр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('356','Государство в Центральной Африке.','заир');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('357','Французский писатель, роман \"Жерминаль\".','золя');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('358','Один из изобретателей телефона, шотландец.','белл');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('359','Порт на реке Луара во Франции.','нант');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('360','Столбообразное тело в жерле вулкана.','некк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('361','Премьер-министр Индии, сподвижник М.К.Ганди.','неру');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('362','Французский композитор, музыка \"Марсельеза\".','лиль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('363','Французский композитор, опера \"Сон в летнюю ночь\".','тома');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('364','Место переправы через реку.','брод');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('365','Роман Ф.М.Достоевского .','бесы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('366','Роман Э.Золя .','нана');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('367','Колдовство, волшебство.','чары');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('368','Стихотворение С.Есенина .','чары');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('369','Опера Ж.Массне .','таис');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('370','Американский писатель, роман \"Приключения Гекльберри Финна\".','твен');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('371','Древнегреческий баснописец.','эзоп');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('372','Русский советский писатель, соавтор романа \"12 стульев\".','ильф');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('373','Английский математик, разработавший алгебру логики.','буль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('374','Французский писатель-фантаст, роман \"Планета обезьян\".','буль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('375','Французский писатель, роман \"Набоб\".','доде');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('376','Французский писатель, роман \"Калигула\".','камю');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('377','Немецкий писатель, роман \"Будденброки\".','манн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('378','Картофельная крупа.','саго');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('379','Столица Перу.','лима');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('380','Порт во Франции у слияния рек Рона и Сона.','лион');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('381','Река в Прикаспийской низменности.','урал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('382','Марка отечественного автомобиля .','урал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('383','Горная система на границе Европы и Азии.','урал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('384','Русский живописец, картина \"Бородино\".','рубо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('385','Русский художник, панорама \"Бородинская битва\".','рубо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('386','В греческой мифологии супруга спартанского царя Тиндарея.','леда');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('387','Спутник Юпитера.','леда');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('388','Спутник Сатурна.','феба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('389','Созвездие Южного полушария.','чаша');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('390','Округлый сосуд.','чаша');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('391','Сделка с немедленной оплатой.','спот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('392','Женское имя (лат. пышная, сноп).','юлия');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('393','Тело убитого крупного зверя.','туша');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('394','Двухмачтовое судно с прямыми парусами.','бриг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('395','Восковые ячейки пчелиного жилища.','соты');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('396','Помещение для мытья с парилкой.','баня');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('397','Запряженная ишаком двухколесная повозка.','арба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('398','Чернокожий, негр.','арап');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('399','Библейский первый мужчина.','адам');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('400','Строительный материал, балка.','брус');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('401','Отчаянный высокий вопль.','визг');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('402','Способность осуществлять поставленные перед собой цели.','воля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('403','Грузовое помещение на корабле.','трюм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('404','Река в Германии.','рейн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('405','Отец одного из супругов по отношению к родителям другого супруга.','сват');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('406','Город и река в Коми.','инта');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('407','Женское имя (др. евр. радость).','анна');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('408','Легендарный бразильский футболист.','пеле');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('409','Ловкий, искусный прием.','трюк');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('410','Столица Индии.','дели');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('411','Река в Московской области, левый приток Оки.','нара');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('412','Первая столица Японии.','нара');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('413','Освежающий летний напиток.','квас');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('414','Южная птица отряда голенастых.','ибис');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('415','В древнегреческой мифологии бог любви.','эрот');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('416','Королевский футбольный клуб Испании .','реал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('417','Старинная испанская серебряная монета.','реал');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('418','Бывшая столица Германии.','бонн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('419','Спутник Юпитера.','теба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('420','Спутник Юпитера.','фива');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('421','Отклонение в сторону повышения рыночной цены золота.','ажио');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('422','Деталь затвора огнестрельного оружия.','боек');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('423','Островное государство в Центральной Америке.','куба');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('424','Курортный город в Грузии.','поти');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('425','Город в Германии, в котором родился К. Маркс.','трир');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('426','Город в Италии с \"падающей башней\".','пиза');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('427','Прежнее название поэта.','пиит');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('428','Сибирские валенки.','пимы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('429','Меховые сапоги у северных народов.','пимы');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('430','Американский полярный исследователь.','пири');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('431','Государство в Западной Азии.','ирак');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('432','Государство в Западной Африке.','мали');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('433','Государство в Юго-Восточной Азии.','лаос');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('434','Государство в Западной Африке.','того');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('435','Областной центр в Забайкалье.','чита');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('436','Серия советских космических кораблей .','союз');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('437','Служебное слово, соединяющее преложения и слова внутри предложения.','союз');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('438','Государственное или общественное объединение.','союз');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('439','Объединение, союз.','уния');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('440','Объединение православной и католической церквей.','уния');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('441','Польский парламент.','сейм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('442','Список блюд в ресторане.','меню');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('443','Единица измерения.','мера');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('444','Старая русская единица емкости сыпучих тел.','мера');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('445','Часть чего-либо.','доля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('446','Участь, судьба.','доля');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('447','Французский изобретатель телеграфа.','бодо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('448','Итальянский композитор, основатель русского балета, балет \"Конек-Горбунок\".','пуни');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('449','Тонкий слой древесины, получаемый лущением.','шпон');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('450','Многослойная фанера.','шпон');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('451','Гробница для хранения святых мощей.','рака');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('452','Первая выгонка вина из барды.','рака');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('453','Тонкие волнообразные листы.','гофр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('454','Знакомство и связи, используемые в личных интересах.','блат');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('455','Стальная заготовка квадратного сечения.','блюм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('456','Снасть, укрепляемая на концах рея для его поворота.','брас');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('457','Минерал для очистки металлов при пайке.','бура');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('458','Сложенные в виде вала и укрытые для хранения овощи, корнеплоды.','бурт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('459','Хлопчатобумажная плотная ткань.','бязь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('460','Наполнение легких воздухом.','вдох');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('461','Часть теннисной партии.','гейм');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('462','Клинообразная дощечка с пазами для покрытия крыши.','гонт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('463','Прорванное или проломанное отверстие.','дыра');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('464','Женское имя (греч. вторая).','алла');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('465','Псевдоним Н.В.Гоголя.','алов');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('466','Марка немецкого автомобиля .','ауди');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('467','Марка французского автомобиля .','пежо');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('468','Марка американского автомобиля .','додж');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('469','Марка шведского автомобиля .','сааб');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('470','Марка итальянского автомобиля .','фиат');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('471','Марка американского автомобиля .','форд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('472','38-й президент США.','форд');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('473','Марка отечественного легкового автомобиля .','лада');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('474','Богиня красоты, любви и брака у древних славян.','лада');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('475','Отец.','батя');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('476','Французский математик, труды по теории алгебраических уравнений.','безу');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('477','Герой одесских рассказов Исаака Бабеля.','беня');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('478','Столица Швейцарии.','берн');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('479','Поперечная балка, соединяющая борта корабля.','бимс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('480','Тонкая лепешка, знаменитое блюдо русской кухни.','блин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('481','Холодный приморский ветер со склонов гор.','бора');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('482','Боковая стенка корпуса судна.','борт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('483','Хозяин, начальник, руководитель.','босс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('484','Нидерландский живописец, картина \"Искушение святого Антония\".','босх');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('485','Химический элемент, едкая дымящаяся жидкость с неприятным запахом.','бром');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('486','Самое сухое шампанское.','брют');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('487','Маленький сигнальный плавучий поплавок.','буек');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('488','Солдат, боец.','воин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('489','Денежная единица Кореи.','вона');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('490','Молочные железы коровы.','вымя');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('491','Самое простонародное имя у немцев.','ганс');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('492','Дощечки для покрытия крыш.','гарт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('493','Типографский сплав.','гарт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('494','Составитель словаря русского языка.','даль');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('495','Английское холодное оружие, короткое метательное копье, дротик.','дарт');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('496','Знаток, мастер своего дела.','дока');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('497','Лицо женского пола по отношению к своим родителям.','дочь');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('498','Порт в Великобритании у пролива Па-де-Кале.','дувр');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('499','Вирусная болезнь парнокопытных животных.','ящур');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('500','Выдающийся советский вратарь.','яшин');
INSERT INTO `chat_vopros` (`id`,`vopros`,`otvet`) VALUES ('501','Левый приток Москва-реки.','яуза');

CREATE TABLE `golos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1024) DEFAULT NULL,
  `id_var` int DEFAULT NULL,
  `var1` varchar(1024) DEFAULT NULL,
  `var2` varchar(1024) DEFAULT NULL,
  `var3` varchar(1024) DEFAULT '0',
  `var4` varchar(1024) DEFAULT '0',
  `var5` varchar(1024) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `golos_var` (
  `id` int NOT NULL AUTO_INCREMENT,
  `var1` varchar(1024) DEFAULT NULL,
  `var2` varchar(1024) DEFAULT NULL,
  `id_user` int DEFAULT '0',
  `id_golos` int DEFAULT NULL,
  `var3` varchar(1024) DEFAULT '0',
  `var4` varchar(1024) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `gorod_conf` (
  `open` varchar(2) NOT NULL,
  `kopi` int NOT NULL,
  `kopi_v` varchar(32) NOT NULL,
  `kopi_k` varchar(32) NOT NULL,
  `kopi_time` int NOT NULL,
  `luna` int NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `gorod_firm` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(300) NOT NULL,
  `opis` varchar(250) NOT NULL,
  `lasttake` bigint NOT NULL,
  `dohod` int NOT NULL,
  `balans` int NOT NULL,
  `user` varchar(32) NOT NULL,
  `date` bigint NOT NULL,
  `update` bigint NOT NULL,
  `pritok` int NOT NULL,
  `birga` varchar(3) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `gorod_security` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `price` int NOT NULL,
  `uron` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `gorod_tbega` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(32) NOT NULL,
  `bet` smallint NOT NULL,
  `last` varchar(32) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `gorod_tur` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `opis` varchar(250) NOT NULL,
  `price` int NOT NULL,
  `path` varchar(15) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `jurnal` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_kont` int DEFAULT NULL,
  `msg` varchar(1000) DEFAULT NULL,
  `read` enum('0','1') DEFAULT '0',
  `gde` enum('forum','chat','dk','selsovet') DEFAULT NULL,
  `gde_id` varchar(1024) DEFAULT NULL,
  `time` varchar(1024) DEFAULT NULL,
  `type` enum('otvet','quote') DEFAULT 'otvet',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_almaznaya_belts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_arena_batle` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `level` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `status` enum('0','1','2') DEFAULT '0',
  `locked` enum('0','1','2') NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE `kolhoz_arena_invite` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_arena` int DEFAULT NULL,
  `id_who` int DEFAULT NULL,
  `time` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_arena_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_arena` int NOT NULL,
  `id_user` int NOT NULL,
  `id_who` int NOT NULL,
  `type` enum('1','2','3') CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci DEFAULT NULL,
  `sila` mediumint NOT NULL,
  `krit` enum('0','1') NOT NULL DEFAULT '0',
  `plant` mediumint NOT NULL,
  `time` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_arena` (`id_arena`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE `kolhoz_ban` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_who` int DEFAULT NULL,
  `msg` varchar(1024) DEFAULT NULL,
  `time` int DEFAULT '0',
  `izg` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_who` (`id_who`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_blacklist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_ank` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_chat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `mother` int DEFAULT '0',
  `pos` int DEFAULT '0',
  `admod` set('0','1') DEFAULT '0',
  `type` enum('room','komm') DEFAULT 'room',
  `msg` varchar(10000) DEFAULT NULL,
  `opis` varchar(10000) DEFAULT NULL,
  `name` varchar(1024) DEFAULT NULL,
  `otvet` int DEFAULT '0',
  `vopros` int DEFAULT NULL,
  `umnik_st` set('0','1','2','3','4') DEFAULT '0',
  `shutnik` set('0','1') NOT NULL DEFAULT '0',
  `privat` int DEFAULT NULL,
  `last_active` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_chat_viewers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL DEFAULT '0',
  `id_room` int NOT NULL DEFAULT '0',
  `time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `kolhoz_collective` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(24) DEFAULT NULL,
  `rating` bigint DEFAULT '0',
  `money` bigint DEFAULT '0',
  `rubies` bigint DEFAULT '0',
  `level` int DEFAULT '1',
  `tehnika` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `time_obmen` int DEFAULT '0',
  `station` enum('0','1') DEFAULT '0',
  `flowerbed` enum('0','1') DEFAULT '0',
  `rating_gos` bigint DEFAULT '0',
  `titleText` varchar(64) DEFAULT NULL,
  `titleText_user` int DEFAULT NULL,
  `titleText_time` int DEFAULT NULL,
  `soil` int DEFAULT '0',
  `irrigate` int DEFAULT '0',
  `scholl` int DEFAULT '0',
  `vet` int DEFAULT '0',
  `bank` int DEFAULT '0',
  `lib` enum('0','1') DEFAULT '0',
  `greenhouse` int DEFAULT '0',
  `school` int DEFAULT '0',
  `nalog` int DEFAULT '0',
  `time_nalog` int DEFAULT NULL,
  `users_add` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `level` (`level`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_ahlist` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `time` int DEFAULT '0',
  `heli` enum('1','2','3','4') DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_cash` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `type` enum('rubies','money') DEFAULT 'rubies',
  `time` int DEFAULT '0',
  `count` bigint DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_collective` (`id_collective`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_chat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `msg` varchar(10000) DEFAULT NULL,
  `otvet` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_collective` (`id_collective`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_club` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_collective` int DEFAULT NULL,
  `id_user` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `mother` int DEFAULT '0',
  `guest` set('0','1') DEFAULT '0',
  `type` enum('razdel','tema','komm') DEFAULT 'razdel',
  `msg` varchar(10000) DEFAULT NULL,
  `name` varchar(1024) DEFAULT NULL,
  `locked` enum('0','1') DEFAULT '0',
  `otvet` int DEFAULT '0',
  `pined` enum('0','1') DEFAULT '0',
  `pos` int DEFAULT '0',
  `time_obnov` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_collective` (`id_collective`),
  KEY `id_user` (`id_user`),
  KEY `mother` (`mother`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_comp` (
  `id` int NOT NULL AUTO_INCREMENT,
  `time` int DEFAULT '0',
  `id_gos` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_comp_user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT '0',
  `id_comp` int DEFAULT '0',
  `count` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_gos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `time` int DEFAULT '0',
  `id_plant` int DEFAULT '0',
  `type` enum('rating','harvest') DEFAULT 'rating',
  `active` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_gos_ct` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_collective` int DEFAULT '0',
  `id_gos` int DEFAULT '0',
  `count` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_hangar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `time` int DEFAULT '0',
  `gaz` int DEFAULT '0',
  `heli` enum('1','2','3','4') DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_heli` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `gaz` int DEFAULT '0',
  `time` int DEFAULT '0',
  `heli` enum('0','1','2','3','4') DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_collective` (`id_collective`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `id_who` int DEFAULT NULL,
  `time` int DEFAULT '0',
  `type` enum('in','out','st_up','st_down') DEFAULT 'in',
  `status` enum('1','2','3','4','5','6','7') DEFAULT '1',
  `dei` enum('who','user') DEFAULT 'user',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_collective` (`id_collective`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_invite` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `id_who` int DEFAULT NULL,
  `time` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_collective` (`id_collective`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_rating` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `time` int DEFAULT '0',
  `count` bigint DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_rating_gos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `time` int DEFAULT '0',
  `count` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_collective` (`id_collective`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_collective_user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_collective` int DEFAULT NULL,
  `rating` bigint DEFAULT '0',
  `money` bigint DEFAULT '0',
  `rubies` bigint DEFAULT '0',
  `time` int DEFAULT '0',
  `status` enum('1','2','3','4','5','6','7') DEFAULT '1',
  `rubies_week` bigint DEFAULT '0',
  `rating_week` bigint DEFAULT '0',
  `rating_gos` bigint DEFAULT '0',
  `tehnika` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_collective` (`id_collective`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_factground` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_fact` int DEFAULT '0',
  `time` int DEFAULT '0',
  `time_money` int DEFAULT '0',
  `level` int DEFAULT '1',
  `time_money2` int DEFAULT '0',
  `time_rf` int DEFAULT '0',
  `last_rf` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_factories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1000) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `money` int DEFAULT '0',
  `rating` varchar(1000) DEFAULT '0',
  `level` int DEFAULT '1',
  `work` varchar(1000) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;


CREATE TABLE `kolhoz_fish` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `money` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('1','Верховодка','750','1000','6','3600','1360','60','30');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('2','Бычок','1000','3000','8','10800','1800','180','32');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('3','Красноперка','1250','6000','10','18000','2200','240','34');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('4','Карась','1750','8000','12','28800','6500','600','36');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('5','Плотва','2250','10000','14','43200','6500','780','38');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('6','Линь','3500','12000','16','64800','8000','840','40');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('7','Карп','4500','20000','18','79200','9250','900','42');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('8','Окунь','5500','50000','20','93600','10500','1080','44');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('9','Толстолобик','6000','80000','30','115200','15300','1200','45');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('10','Щука','7600','100000','50','144000','17000','1320','47');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('11','Креветка','90000','110000','60','172800','185600','1440','49');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('12','Устрица','100000','130000','80','208800','246600','1560','51');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('13','Белый Амур','120000','145000','120','237600','267600','1680','53');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('14','Осетр','175000','185000','150','259200','323400','1800','55');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('15','Белуга','250000','500000','180','302400','323400','2040','57');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('16','Семга','275000','625000','200','345600','426000','2160','58');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('17','Лосось','300000','700000','250','388800','470000','2400','60');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('18','Форель','325000','800000','280','432000','480000','2640','62');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('19','Стерлядь','350000','900000','350','504000','507000','2760','64');
INSERT INTO `kolhoz_fish` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('21','Морской ëж','7000','90000','40','128400','16000','1260','46');

CREATE TABLE `kolhoz_fishing` (
  `id` int NOT NULL,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `info` varchar(256) DEFAULT NULL,
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_food` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;


CREATE TABLE `kolhoz_forest` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1000) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `money` int DEFAULT '0',
  `rating` varchar(1000) DEFAULT '0',
  `level` int DEFAULT '1',
  `work` varchar(1000) DEFAULT '0',
  `stat` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_forum` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `mother` int DEFAULT '0',
  `admod` set('0','1') DEFAULT '0',
  `type` enum('razdel','tema','komm') DEFAULT 'razdel',
  `msg` varchar(10000) DEFAULT NULL,
  `name` varchar(1024) DEFAULT NULL,
  `locked` enum('0','1') DEFAULT '0',
  `otvet` int DEFAULT '0',
  `pined` enum('0','1') DEFAULT '0',
  `pos` int DEFAULT '0',
  `time_obnov` int DEFAULT '0',
  `visit` text,
  `golos` int DEFAULT NULL,
  UNIQUE KEY `id` (`id`),
  KEY `mother` (`mother`),
  KEY `id_user` (`id_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_friends` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_ank` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_gift` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1024) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `id_cat` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('3','Маргарита','10','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('4','Легкость','5','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('5','Аромат','5','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('6','Свежесть','5','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('7','Бодрость','5','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('8','Дижестив','5','2');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('9','Клубника','10','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('10','Ассорти','5','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('11','Десерт','3','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('12','Малина','6','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('13','Мороженое','5','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('14','Пирожное','4','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('15','Торт','1','3');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('16','Утёнок','1','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('17','Слоник','3','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('18','Зайка','10','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('19','Лапа','5','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('20','Милашка','5','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('21','Озорник','5','4');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('22','Золотое сердце','30','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('23','Медальон \"Любящее сердце\"','10','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('24','Медальон \"Энергия жизни\"','5','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('25','Кольцо с сапфиром','20','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('26','Кольцо с рубином','25','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('27','Обручальное кольцо','50','5');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('28','С любовью','15','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('29','Букет','1','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('30','Тебе с нежностью','1','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('31','Волшебство','1','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('32','Легкого настроения','1','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('33','Ромашки','10','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('34','Роза','5','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('35','Подснежники','10','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('36','Букет невесты','5','6');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('37','Джип','10000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('38','Парфюм','10000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('39','Ноутбук','10000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('40','Пистолет','10000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('41','Гламурные тапочки','50000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('42','Сувенир','50000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('43','Rolex','100000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('44','Для Королевы...','100000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('45','Финансовых успехов!','50000','7');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('46','Лови жука','500','8');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('47','Сковорода','500','8');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('48','В добрый путь!','500','8');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('49','Ученье - свет!','500','8');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('50','Вредина','500','8');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('51','Самой милой','1000','9');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('52','Нежная','1500','9');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('53','С 8 марта','1000','9');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('54','С женским днем','1500','9');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('55','Поздравляю','2000','9');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('56','С праздником!','1000','10');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('57','С праздником!','1000','10');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('59','С праздником!','1000','10');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('60','С праздником!','1000','10');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('61','С праздником!','1000','10');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('62','Ето мой подарок тебе','10000','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('63','Спасибо за регистрацию','10000','12');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('64','Чтобы всё было хорошо','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('65','Огромного счастья','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('66','С днём рожденения','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('67','Спасибо','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('68','Мечтаю о тебе','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('69','Love','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('70','Ты прелисть','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('71','Моё серце с тобой','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('72','Большой любви','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('73','Ты мой котик','10000','14');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('74','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('75','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('76','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('77','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('78','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('79','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('80','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('81','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('82','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('83','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('84','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('85','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('86','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('87','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('88','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('89','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('90','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('91','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('92','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('93','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('94','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('95','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('96','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('97','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('98','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('99','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('100','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('101','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('102','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('103','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('104','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('105','Ничоси','1000','15');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('106','поцелуй и я стану принцем','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('107','Для тебя ','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('108','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('109','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('110','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('111','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('112','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('113','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('114','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('115','тебе','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('116','самой самой','500','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('117','love','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('118','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('119','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('120','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('121','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('122','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('123','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('124','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('125','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('126','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('127','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('128','Кекс','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('129','Крутой!','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('130','Тебе','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('131','Галстук','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('132','пиво:)','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('133','другу','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('134','ремонт','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('135','Сигара','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('136','кубок чемпиона','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('137','С днем рождения!','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('138','напиши а то скучаю','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('139','хорошего рабочего дня ','500','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('140','роллы','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('141','шоколад','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('142','ледяной рожок','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('143','оливье','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('144','поп-корн','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('145','чиз-кейк','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('146','вишенки :)','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('147','Малиновое варенье','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('148','соленья','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('149','леденец','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('150','тортик','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('151','конфетка','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('152','тосты','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('153','пицца','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('154','торт-лимонка','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('155','шашлычек','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('156','борщ','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('157','латте','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('158','клубничное мороженое','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('159','доброе утро ','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('160','клубничка','500','17');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('161','лехкость','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('162','маргаритка','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('163','аромат','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('164','свежесть','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('165','бодрость','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('166','кофе','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('167','рыбка к пиву','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('168','молоко','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('169','вино','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('170','стратегический запас','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('171','минералка','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('172','кофе для любимой ','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('173','шампанское','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('174','на двоих ','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('175','чай с лимоном','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('176','джажестив','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('177','виски','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('178','кофе с круасаном','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('179','элитный алкоголь','50000','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('180','коктель','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('181','шампанское','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('182','малиновый коктель','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('183','апельсиновый сок','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('184','горячий шоколад','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('185',':)','500','18');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('186','Тебе!','1000','19');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('187','Цветочки','1000','19');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('188','Тебе с любовью!','1500','19');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('189','Самой красивой','1000','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('190','Люблю!','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('191','Оно бьётся... ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('192','Я живу тобой!','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('193','Поцелуй ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('194','Целую тебя нежно! ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('195','Моё счастье','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('196','Обнимашки','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('197','Люблю...','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('198','Конверт с сердцем','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('199','Медвежата ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('200','Сердце ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('201','Ремень','1000','11');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('202','Не зли','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('203','Хм','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('204','Хочу','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('205','Пфф','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('206','Лол','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('207','Гыыы','1000','21');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('208','Самой родной:*','1000','16');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('209','Люблю тебя родной','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('210','Люблю тебя ','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('211','Я очень тебя люблю','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('212','Ты только мой','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('213','Ты только моя','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('214','Моей королеве','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('215','Я тебя не кому не отдам','1000','20');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('216','Важен и нужен','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('217','Ты классная','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('218','Хороший парень','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('219','Царь','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('220','Как-то так','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('221','Ты лучше всех!','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('222','Ты Супер!','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('223','Ты самый','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('224','Один такой','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('225','Люблю... ','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('226','Хорошо! ','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('227','Скажу тебе! ','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('228','Для тебя! ','1000','22');
INSERT INTO `kolhoz_gift` (`id`,`name`,`cena`,`id_cat`) VALUES ('229','Хочу к тебе! ','1000','22');

CREATE TABLE `kolhoz_gift_cat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1024) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('2','Напитки');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('3','Вкусности');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('4','Игрушки');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('5','Украшения');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('6','Цветы');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('7','Премиум');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('8','Повседневные');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('9','Праздничные ');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('10','9 мая');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('11','Мужщинам');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('12','С регистрацией');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('13','Откритки');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('14','Открытки');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('15','Ничоси');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('16','девушкам');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('17','вкусности');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('18','напитки');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('19','Цветы');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('20','Влюбленным ');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('21','Мэмы');
INSERT INTO `kolhoz_gift_cat` (`id`,`name`) VALUES ('22','Скажи словами...');

CREATE TABLE `kolhoz_gifts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_kont` int DEFAULT NULL,
  `id_gift` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `read` set('0','1') DEFAULT '0',
  `msg` varchar(1024) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_ground` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT '0',
  `soil` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `cultivator` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_plant` (`id_plant`),
  KEY `time` (`time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_ground_f` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT '0',
  `soil` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `cultivator` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_plant` (`id_plant`),
  KEY `time` (`time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_ground_sh` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT '0',
  `soil` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `cultivator` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_plant` (`id_plant`),
  KEY `time` (`time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_jalob` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` varchar(5000) NOT NULL,
  `id_jalob` varchar(5000) NOT NULL,
  `id_who` varchar(5000) NOT NULL,
  `msg` varchar(5000) NOT NULL,
  `msg_jalob` varchar(5000) NOT NULL,
  `read` varchar(5000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `kolhoz_korm` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_korm` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('1','Зерно','50','10','3600','1');
INSERT INTO `kolhoz_korm` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('2','Комбикорм','100','50','7200','10');
INSERT INTO `kolhoz_korm` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('3','Муха','350','100','14400','20');
INSERT INTO `kolhoz_korm` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('4','Рачки','750','400','19440','30');
INSERT INTO `kolhoz_korm` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('5','Крилевые хлопья','1250','800','129600','40');

CREATE TABLE `kolhoz_lab_m` (
  `id_user` varchar(32) NOT NULL,
  `5` varchar(32) NOT NULL,
  `6` varchar(32) NOT NULL,
  `7` varchar(32) NOT NULL,
  `8` varchar(32) NOT NULL,
  `9` varchar(32) NOT NULL,
  `10` varchar(32) NOT NULL,
  `11` varchar(32) NOT NULL,
  `12` varchar(32) NOT NULL,
  `13` varchar(32) NOT NULL,
  `14` varchar(32) NOT NULL,
  `15` varchar(32) NOT NULL,
  `16` varchar(32) NOT NULL,
  `17` varchar(32) NOT NULL,
  `18` varchar(32) NOT NULL,
  `19` varchar(32) NOT NULL,
  `20` varchar(32) NOT NULL,
  `21` varchar(32) NOT NULL,
  `22` varchar(32) NOT NULL,
  `23` varchar(32) NOT NULL,
  `24` varchar(32) NOT NULL,
  `25` varchar(32) NOT NULL,
  `26` varchar(32) NOT NULL,
  `27` varchar(32) NOT NULL,
  `28` varchar(32) NOT NULL,
  `29` varchar(32) NOT NULL,
  `30` varchar(32) NOT NULL,
  `31` varchar(32) NOT NULL,
  `32` varchar(32) NOT NULL,
  `33` varchar(32) NOT NULL,
  `34` varchar(32) NOT NULL,
  `35` varchar(32) NOT NULL,
  `36` varchar(32) NOT NULL,
  `37` varchar(32) NOT NULL,
  `38` varchar(32) NOT NULL,
  `39` varchar(32) NOT NULL,
  `40` varchar(32) NOT NULL,
  `41` varchar(32) NOT NULL,
  `42` varchar(32) NOT NULL,
  `43` varchar(32) NOT NULL,
  `44` varchar(32) NOT NULL,
  `45` varchar(32) NOT NULL,
  `46` varchar(32) NOT NULL,
  `47` varchar(32) NOT NULL,
  `48` varchar(32) NOT NULL,
  `49` varchar(32) NOT NULL,
  `50` varchar(32) NOT NULL,
  `51` varchar(32) NOT NULL,
  `52` varchar(32) NOT NULL,
  `53` varchar(32) NOT NULL,
  `54` varchar(32) NOT NULL,
  `55` varchar(32) NOT NULL,
  `56` varchar(32) NOT NULL,
  `57` varchar(32) NOT NULL,
  `58` varchar(32) NOT NULL,
  `59` varchar(32) NOT NULL,
  `60` varchar(32) NOT NULL,
  `61` varchar(32) NOT NULL,
  `62` varchar(32) NOT NULL,
  `63` varchar(32) NOT NULL,
  `64` varchar(32) NOT NULL,
  `65` varchar(32) NOT NULL,
  `66` varchar(32) NOT NULL,
  `67` varchar(32) NOT NULL,
  `68` varchar(32) NOT NULL,
  `69` varchar(32) NOT NULL,
  `70` varchar(32) NOT NULL,
  `71` varchar(32) NOT NULL,
  `72` varchar(32) NOT NULL,
  `73` varchar(32) NOT NULL,
  `74` varchar(32) NOT NULL,
  `75` varchar(32) NOT NULL,
  `76` varchar(32) NOT NULL,
  `77` varchar(32) NOT NULL,
  `78` varchar(32) NOT NULL,
  `79` varchar(32) NOT NULL,
  `80` varchar(32) NOT NULL,
  `81` varchar(32) NOT NULL,
  `82` varchar(32) NOT NULL,
  `83` varchar(32) NOT NULL,
  `84` varchar(32) NOT NULL,
  `85` varchar(32) NOT NULL,
  `86` varchar(32) NOT NULL,
  `87` varchar(32) NOT NULL,
  `88` varchar(32) NOT NULL,
  `89` varchar(32) NOT NULL,
  `90` varchar(32) NOT NULL,
  `91` varchar(32) NOT NULL,
  `92` varchar(32) NOT NULL,
  `93` varchar(32) NOT NULL,
  `94` varchar(32) NOT NULL,
  `95` varchar(32) NOT NULL,
  `96` varchar(32) NOT NULL,
  `97` varchar(32) NOT NULL,
  `98` varchar(32) NOT NULL,
  `99` varchar(32) NOT NULL,
  `100` varchar(32) NOT NULL,
  `101` varchar(32) NOT NULL,
  `102` varchar(32) NOT NULL,
  `103` varchar(32) NOT NULL,
  `104` varchar(32) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_lab_o` (
  `id_user` varchar(32) NOT NULL,
  `5` varchar(32) NOT NULL,
  `6` varchar(32) NOT NULL,
  `7` varchar(32) NOT NULL,
  `8` varchar(32) NOT NULL,
  `9` varchar(32) NOT NULL,
  `10` varchar(32) NOT NULL,
  `11` varchar(32) NOT NULL,
  `12` varchar(32) NOT NULL,
  `13` varchar(32) NOT NULL,
  `14` varchar(32) NOT NULL,
  `15` varchar(32) NOT NULL,
  `16` varchar(32) NOT NULL,
  `17` varchar(32) NOT NULL,
  `18` varchar(32) NOT NULL,
  `19` varchar(32) NOT NULL,
  `20` varchar(32) NOT NULL,
  `21` varchar(32) NOT NULL,
  `22` varchar(32) NOT NULL,
  `23` varchar(32) NOT NULL,
  `24` varchar(32) NOT NULL,
  `25` varchar(32) NOT NULL,
  `26` varchar(32) NOT NULL,
  `27` varchar(32) NOT NULL,
  `28` varchar(32) NOT NULL,
  `29` varchar(32) NOT NULL,
  `30` varchar(32) NOT NULL,
  `31` varchar(32) NOT NULL,
  `32` varchar(32) NOT NULL,
  `33` varchar(32) NOT NULL,
  `34` varchar(32) NOT NULL,
  `35` varchar(32) NOT NULL,
  `36` varchar(32) NOT NULL,
  `37` varchar(32) NOT NULL,
  `38` varchar(32) NOT NULL,
  `39` varchar(32) NOT NULL,
  `40` varchar(32) NOT NULL,
  `41` varchar(32) NOT NULL,
  `42` varchar(32) NOT NULL,
  `43` varchar(32) NOT NULL,
  `44` varchar(32) NOT NULL,
  `45` varchar(32) NOT NULL,
  `46` varchar(32) NOT NULL,
  `47` varchar(32) NOT NULL,
  `48` varchar(32) NOT NULL,
  `49` varchar(32) NOT NULL,
  `50` varchar(32) NOT NULL,
  `51` varchar(32) NOT NULL,
  `52` varchar(32) NOT NULL,
  `53` varchar(32) NOT NULL,
  `54` varchar(32) NOT NULL,
  `55` varchar(32) NOT NULL,
  `56` varchar(32) NOT NULL,
  `57` varchar(32) NOT NULL,
  `58` varchar(32) NOT NULL,
  `59` varchar(32) NOT NULL,
  `60` varchar(32) NOT NULL,
  `61` varchar(32) NOT NULL,
  `62` varchar(32) NOT NULL,
  `63` varchar(32) NOT NULL,
  `64` varchar(32) NOT NULL,
  `65` varchar(32) NOT NULL,
  `66` varchar(32) NOT NULL,
  `67` varchar(32) NOT NULL,
  `68` varchar(32) NOT NULL,
  `69` varchar(32) NOT NULL,
  `70` varchar(32) NOT NULL,
  `71` varchar(32) NOT NULL,
  `72` varchar(32) NOT NULL,
  `73` varchar(32) NOT NULL,
  `74` varchar(32) NOT NULL,
  `75` varchar(32) NOT NULL,
  `76` varchar(32) NOT NULL,
  `77` varchar(32) NOT NULL,
  `78` varchar(32) NOT NULL,
  `79` varchar(32) NOT NULL,
  `80` varchar(32) NOT NULL,
  `81` varchar(32) NOT NULL,
  `82` varchar(32) NOT NULL,
  `83` varchar(32) NOT NULL,
  `84` varchar(32) NOT NULL,
  `85` varchar(32) NOT NULL,
  `86` varchar(32) NOT NULL,
  `87` varchar(32) NOT NULL,
  `88` varchar(32) NOT NULL,
  `89` varchar(32) NOT NULL,
  `90` varchar(32) NOT NULL,
  `91` varchar(32) NOT NULL,
  `92` varchar(32) NOT NULL,
  `93` varchar(32) NOT NULL,
  `94` varchar(32) NOT NULL,
  `95` varchar(32) NOT NULL,
  `96` varchar(32) NOT NULL,
  `97` varchar(32) NOT NULL,
  `98` varchar(32) NOT NULL,
  `99` varchar(32) NOT NULL,
  `100` varchar(32) NOT NULL,
  `101` varchar(32) NOT NULL,
  `102` varchar(32) NOT NULL,
  `103` varchar(32) NOT NULL,
  `104` varchar(32) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_lab_t` (
  `id_user` varchar(32) NOT NULL,
  `5` varchar(32) NOT NULL,
  `6` varchar(32) NOT NULL,
  `7` varchar(32) NOT NULL,
  `8` varchar(32) NOT NULL,
  `9` varchar(32) NOT NULL,
  `10` varchar(32) NOT NULL,
  `11` varchar(32) NOT NULL,
  `12` varchar(32) NOT NULL,
  `13` varchar(32) NOT NULL,
  `14` varchar(32) NOT NULL,
  `15` varchar(32) NOT NULL,
  `16` varchar(32) NOT NULL,
  `17` varchar(32) NOT NULL,
  `18` varchar(32) NOT NULL,
  `19` varchar(32) NOT NULL,
  `20` varchar(32) NOT NULL,
  `21` varchar(32) NOT NULL,
  `22` varchar(32) NOT NULL,
  `23` varchar(32) NOT NULL,
  `24` varchar(32) NOT NULL,
  `25` varchar(32) NOT NULL,
  `26` varchar(32) NOT NULL,
  `27` varchar(32) NOT NULL,
  `28` varchar(32) NOT NULL,
  `29` varchar(32) NOT NULL,
  `30` varchar(32) NOT NULL,
  `31` varchar(32) NOT NULL,
  `32` varchar(32) NOT NULL,
  `33` varchar(32) NOT NULL,
  `34` varchar(32) NOT NULL,
  `35` varchar(32) NOT NULL,
  `36` varchar(32) NOT NULL,
  `37` varchar(32) NOT NULL,
  `38` varchar(32) NOT NULL,
  `39` varchar(32) NOT NULL,
  `40` varchar(32) NOT NULL,
  `41` varchar(32) NOT NULL,
  `42` varchar(32) NOT NULL,
  `43` varchar(32) NOT NULL,
  `44` varchar(32) NOT NULL,
  `45` varchar(32) NOT NULL,
  `46` varchar(32) NOT NULL,
  `47` varchar(32) NOT NULL,
  `48` varchar(32) NOT NULL,
  `49` varchar(32) NOT NULL,
  `50` varchar(32) NOT NULL,
  `51` varchar(32) NOT NULL,
  `52` varchar(32) NOT NULL,
  `53` varchar(32) NOT NULL,
  `54` varchar(32) NOT NULL,
  `55` varchar(32) NOT NULL,
  `56` varchar(32) NOT NULL,
  `57` varchar(32) NOT NULL,
  `58` varchar(32) NOT NULL,
  `59` varchar(32) NOT NULL,
  `60` varchar(32) NOT NULL,
  `61` varchar(32) NOT NULL,
  `62` varchar(32) NOT NULL,
  `63` varchar(32) NOT NULL,
  `64` varchar(32) NOT NULL,
  `65` varchar(32) NOT NULL,
  `66` varchar(32) NOT NULL,
  `67` varchar(32) NOT NULL,
  `68` varchar(32) NOT NULL,
  `69` varchar(32) NOT NULL,
  `70` varchar(32) NOT NULL,
  `71` varchar(32) NOT NULL,
  `72` varchar(32) NOT NULL,
  `73` varchar(32) NOT NULL,
  `74` varchar(32) NOT NULL,
  `75` varchar(32) NOT NULL,
  `76` varchar(32) NOT NULL,
  `77` varchar(32) NOT NULL,
  `78` varchar(32) NOT NULL,
  `79` varchar(32) NOT NULL,
  `80` varchar(32) NOT NULL,
  `81` varchar(32) NOT NULL,
  `82` varchar(32) NOT NULL,
  `83` varchar(32) NOT NULL,
  `84` varchar(32) NOT NULL,
  `85` varchar(32) NOT NULL,
  `86` varchar(32) NOT NULL,
  `87` varchar(32) NOT NULL,
  `88` varchar(32) NOT NULL,
  `89` varchar(32) NOT NULL,
  `90` varchar(32) NOT NULL,
  `91` varchar(32) NOT NULL,
  `92` varchar(32) NOT NULL,
  `93` varchar(32) NOT NULL,
  `94` varchar(32) NOT NULL,
  `95` varchar(32) NOT NULL,
  `96` varchar(32) NOT NULL,
  `97` varchar(32) NOT NULL,
  `98` varchar(32) NOT NULL,
  `99` varchar(32) NOT NULL,
  `100` varchar(32) NOT NULL,
  `101` varchar(32) NOT NULL,
  `102` varchar(32) NOT NULL,
  `103` varchar(32) NOT NULL,
  `104` varchar(32) NOT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_level` (
  `id` int NOT NULL AUTO_INCREMENT,
  `level` varchar(4) DEFAULT '0',
  `rating` varchar(64) DEFAULT '0',
  `rubies` int DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `level` (`level`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('1','2','100','2');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('2','3','250','3');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('3','4','495','4');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('4','5','798','5');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('5','6','1100','6');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('6','7','1500','7');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('7','8','1900','8');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('8','9','2300','9');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('9','10','2800','10');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('10','11','3300','11');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('11','12','3800','12');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('12','13','4400','13');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('13','14','4900','14');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('14','15','5500','15');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('15','16','6100','16');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('16','17','11700','17');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('17','18','21200','18');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('18','19','37100','19');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('19','20','63700','20');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('20','21','107600','21');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('21','22','163300','22');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('22','23','237000','23');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('23','24','398900','24');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('24','25','750100','25');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('25','26','1510000','26');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('26','27','3170000','27');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('27','28','6780000','28');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('28','29','14630000','29');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('29','30','31710000','30');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('30','31','50000000','31');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('31','32','75000000','32');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('32','33','100020000','33');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('33','34','125050000','34');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('34','35','150800000','35');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('35','36','202000900','36');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('36','37','275030000','37');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('37','38','306009000','38');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('38','39','400700000','39');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('39','40','500070000','40');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('40','41','558300854','41');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('41','42','631405741','42');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('42','43','729358655','43');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('43','44','793024251','44');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('45','45','840002697','45');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('46','46','900032698','46');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('47','47','934855632','47');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('48','48','987306741','48');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('49','49','1012685254','49');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('50','50','1023085745','50');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('56','51','1032364489','51');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('57','52','1043085412','52');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('58','53','1055369072','53');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('59','54','1074089996','54');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('60','55','1089652669','55');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('61','56','1300769855','56');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('62','57','1428542693','57');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('63','58','1648056577','58');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('64','59','1766874123','59');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('65','60','1901682811','60');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('66','61','2249887568','61');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('67','62','2975684426','62');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('68','63','3918436878','63');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('69','64','4338426684','64');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('70','65','5379882698','65');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('71','66','6428964288','66');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('72','67','7478065426','67');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('73','68','8556331176','68');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('74','69','9650711366','69');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('75','70','10839871263','70');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('76','71','13985713802','71');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('77','72','19348963588','72');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('78','73','28019963866','73');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('79','74','39559076985','74');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('80','75','52218935236','75');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('81','76','71908426526','76');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('82','77','99086542368','77');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('83','78','124315868547','78');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('84','79','298992641809','79');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('85','80','503338965895','80');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('86','81','1400853365074','81');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('87','82','1925365854118','82');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('88','83','2711136846889','83');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('89','84','4496658963896','84');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('90','85','9845638498687','85');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('91','86','20684429869863','86');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('92','87','40634299874113','87');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('93','88','85988426974236','88');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('94','89','100664483258666','89');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('95','90','1000852684214658','90');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('96','91','2000000000000000','91');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('97','92','3000000000000000','92');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('98','93','4000000000000000','93');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('99','94','5000000000000000','94');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('100','95','6000000000000000','95');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('101','96','7000000000000000','96');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('102','97','8005685002132000','97');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('103','98','9853684236987413','98');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('104','99','10682668588556666','99');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('105','100','13000658000000056','100');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('106','101','16054238877663258','101');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('108','102','18554198796387454','102');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('109','103','20136863977932585','103');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('110','104','25418069713696355','104');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('111','105','30284498680088808','105');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('112','106','35042879856868688','106');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('113','107','40239874268664688','107');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('114','108','46088443434488868','108');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('115','109','50186766388436855','109');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('116','110','60823987568797611','110');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('117','111','70468445668744111','111');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('118','112','120659844368746988','112');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('119','113','135541385476468466','113');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('120','114','145658769874369746','114');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('121','115','160642780885448006','115');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('122','116','175126687976495669','116');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('123','117','185287045666415688','117');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('124','118','200368467968935255','118');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('125','119','220685564646467888','119');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('126','120','240898546556698442','120');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('127','121','257697466846997426','121');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('128','122','269877668874668885','122');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('129','123','280546987455555455','123');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('130','124','300387455884444442','124');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('131','125','325694423687686996','125');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('132','126','340145657466987699','126');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('133','127','361826984423685896','127');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('134','128','379006542269884565','128');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('135','129','390005445668535455','129');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('136','130','415221268842698689','130');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('137','131','428006544658746699','131');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('138','132','444466844885444445','132');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('139','133','465006844268744668','133');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('140','134','487875697269946939','134');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('141','135','500087564667569666','135');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('142','136','533884564455668669','136');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('143','137','551845644455668846','137');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('144','138','579445543654556466','138');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('145','139','598643656767967446','139');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('146','140','608843546443687986','140');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('147','141','632755423688846026','141');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('148','142','655756426984366846','142');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('149','143','665004698468874569','143');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('150','144','678000643956856666','144');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('151','145','689546446980089436','145');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('152','146','699522211889688666','146');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('153','147','720845684526986666','147');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('154','148','735456442805469744','148');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('155','149','745055687456884666','149');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('156','150','758742288984269666','150');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('159','151','769974268004236986','151');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('160','152','786884456756654665','152');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('161','153','798742543546725646','153');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('162','154','814544455448425212','154');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('163','155','826442458084266456','155');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('164','156','841445864133908266','156');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('165','157','852726680742690756','157');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('166','158','869742579887568568','158');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('167','159','887542684596354666','159');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('168','160','898423387496243366','160');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('169','161','910443464646802166','161');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('170','162','920754213398755284','162');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('171','163','935742384368704866','163');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('172','164','945848422880413398','164');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('173','165','954523888423368466','165');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('174','166','969426874350042366','166');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('175','167','977429842390399993','167');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('176','168','989372036854775807','168');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('177','169','998543689368700599','169');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('178','170','1295413668480541682','170');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('179','171','1523372036854775807','171');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('181','172','2459443687446984565','172');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('182','173','2684366429669439746','173');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('183','174','2866848983684442846','174');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('184','175','3128742687536987756','175');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('185','176','3368729798233987121','176');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('186','177','3628743987498635843','177');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('187','178','3865746843697423978','178');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('188','179','4054436842369415548','179');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('189','180','4488654598698423684','180');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('190','181','4658436889756987292','37000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('191','182','4854238749946984384','38000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('192','183','5089842687994297795','39000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('193','184','5387456946875856845','40000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('194','185','5622897536974184696','41000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('195','186','5899574369874935489','42000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('196','187','6187436877543677569','43000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('197','188','6357498493211898436','44000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('198','189','6556985669763547866','45000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('199','190','6766574136774963543','46000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('200','191','6895423687543974666','47000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('201','192','7244863829789635462','48000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('202','193','7468459988497468774','49000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('203','194','7595443654236987661','50000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('204','195','7864469423687418463','51000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('205','196','8328789667792763683','52000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('206','197','8498769886635899668','53000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('207','198','8681268463513688991','54000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('208','199','8879446687442669416','55000');
INSERT INTO `kolhoz_level` (`id`,`level`,`rating`,`rubies`) VALUES ('209','200','9223372036854775807','56000');

CREATE TABLE `kolhoz_loc_euro` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_loc_money` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_loc_rubies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_loc_zkl` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_mail` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_kont` int DEFAULT NULL,
  `time` int DEFAULT NULL,
  `msg` varchar(1024) DEFAULT NULL,
  `read` set('0','1') DEFAULT '0',
  `type` enum('at','to') DEFAULT 'to',
  `sistem` enum('0','1') DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `read` (`read`),
  KEY `id_kont` (`id_kont`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_market` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant2` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_mest` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT '0',
  `soil` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `cultivator` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_paseka` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_pekar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant2` int DEFAULT '0',
  `soil2` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water2` int DEFAULT '0',
  `time_soil2` int DEFAULT '0',
  `bomb` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_pet` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1000) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `money` int DEFAULT '0',
  `rating` varchar(1000) DEFAULT '0',
  `level` int DEFAULT '1',
  `work` varchar(1000) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('1','Шелкопряд','1000','200','300','10','Приносит шелк');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('2','Курица','10000','500','3000','16','Приносит куриные яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('4','Гусыня','100000','700','5000','22','Приносит гусиные яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('5','Корова','150000','700','6000','18','Приносит молоко');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('6','Овечка','175000','800','8000','20','Приносит шерсть');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('7','Пчела','250000','1000','10000','24','Приносит мёд');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('9','Перепелка','1000000','1500','10000','32','Приносит перепелиные яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('10','Шиншила','1750000','1500','20000','30','Приносит мех');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('11','Крокодил','20000000','3000','50000','35','Приносит кожу');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('12','Марал','25000000','5000','75000','36','Приносит рога');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('13','Лебедь','30000000','6000','65000','38','Приносит пух');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('14','Фламинго','32000000','10000','100000','38','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('15','Бобер','35000000','12000','85000','40','Заготавливает древесину');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('16','Панда','38000000','20000','130000','40','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('17','Страус','37000000','15000','110000','41','Приносит страусиные яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('18','Рысь','40000000','26000','170000','41','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('19','Павлин','39000000','20000','140000','42','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('20','Лиса','45000000','34000','220000','42','Ворует яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('21','Сокол','34000000','26000','185000','43','Участвует в соколиной охоте');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('22','Лев','50000000','44000','285000','43','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('23','Индюк','55000000','32000','200000','44','Приносит индюшачьи яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('24','Свинья','60000000','50000','300000','44','Приносит поросят');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('25','Голубь','58000000','38000','220000','45','Работает почтальоном');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('26','Лошадь','65000000','60000','320000','45','Участвует в скачках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('27','Аист','61000000','40000','230000','46','Работает почтальоном');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('28','Белка','68000000','65000','340000','46','Заготовляет орешки');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('29','Чайка','65000000','42000','240000','47','Ловит рыбу');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('30','Ёжик','70000000','70000','360000','47','Собирает яблоки');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('31','Пеликан','66000000','44000','250000','48','Ловит рыбу');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('32','Кенгуру','75000000','75000','380000','48','Приносит кенгурят');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('33','Попугай','67000000','46000','260000','49','Разговаривает');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('34','Кролик','80000000','800000','400000','49','Приносит крольчат');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('35','Сова','68000000','500000','270000','50','Ловит грызунов');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('36','Верблюд','85000000','850000','420000','50','Дает шерсть');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('100','Медведь','90000000','900000','440000','52','Приносит медвежью шкуру');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('101','Попугай экзотический','95000000','950000','460000','54','Приносит экзотические перья');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('102','Пингвин','100000000','1000000','480000','56','Приносит пух');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('103','Черепаха','110000000','1100000','500000','58','Приносит панцири');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('104','Белый Тигр','200000000','1300000','550000','60','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('105','Белый Медведь','300000000','2600000','600000','64','Приносит медвежью шкуру');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('106','Тигр','400000000','3000000','750000','66','Участвует в выставках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('108','Собака','250000000','2000000','570000','62','Охраняет дом');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('113','Котенок','460000000','3500000','800000','68','ловит мышей');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('114','слон','520000000','4000000','850000','70','приносит бивни');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('115','иволга','600000000','4500000','900000','72','приносит перо');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('116','королевская кобра','650000000','5000000','950000','74','приносит яд');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('117','Белый тюлень','700000000','5500000','1000000','76','Приносит мех');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('118','Кошка персидская','750000000','6000000','1500000','78','Участвует в выставках ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('119','Пантера','800000000','6500000','2000000','80','Ловит дичь');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('120','Белый волк','850000000','7000000','2500000','81','Приносит мех');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('121','Снегирь','900000000','7500000','3000000','83','Ворует рябину');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('122','Морская свинка','950000000','8000000','3500000','84','Участвует в выставках ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('123','Питон','1000000000','8500000','4000000','86','Ворует перепелиные яйца');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('124','Мартышка','1100000000','9000000','4500000','87','Ворует золото');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('125','Волк','1200000000','9500000','5000000','88','Ворует зайцев');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('126','Царевна лягушка ','1300000000','10000000','5500000','90','Приносит изумруды');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('127','Улитка','1400000000','10500000','6000000','92','Чистит аквариум ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('128','Ягуар','1500000000','11000000','6500000','93','Выступает в цирке');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('129','Колибри','1600000000','11500000','7000000','94','Приносит нектар');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('130','Обезьяна','1700000000','12000000','7500000','96','Выступает в цирке ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('131','Орел','1800000000','12500000','8000000','97','Ловит птенцов');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('132','Орангутанг','1900000000','13000000','8500000','98','Приносит бананы');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('133','Бабочка','2000000000','13500000','9000000','100','Приносит пыльцу');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('134','Лягушка','2100000000','14000000','9500000','101','Ловит комаров ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('136','Коконопряд','2100000000','14500000','10000000','102','Летает на ночные свидания');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('137','Мандаринка','2100000000','15000000','10500000','103','Участвует в модных показах');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('138','Фазан','2100000000','19000000','15000000','106','Участвия у виставке');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('139','Марской огирок','2100000000','20000000','17000000','110','Для падводнава мира');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('140','Планктон','2100000000','21000000','19000000','115','Для падводнава мира');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('141','Ослик','2100000000','21000000','20000000','120','Для езди верхом');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('142','Бик','2100000000','26000000','25000000','125','Для арени');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('143','ягуар','2100000000','30000000','30000000','130','выступает в цирке ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('144','мартышка','2100000000','33000000','35000000','135','ворует золото');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('145','белый тигр','2100000000','36000000','40000000','140','участвует в выставках ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('146','слон','2100000000','40000000','45000000','145','приносит бивни');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('147','пантера','2100000000','50000000','50000000','150','ловит дичь');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('148','орангутанг','2100000000','60000000','60000000','155','приносит бананы');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('149','бабочка','2100000000','65000000','65000000','160','приносит пыльцу');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('150','золотой тигр','2100000000','75000000','70000000','165','редкий вид');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('151','кошмар','2100000000','85000000','80000000','170','участвует в скачках');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('152','носорог','2100000000','95000000','90000000','175','приносит мясо ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('153','одинокий волк ','2100000000','100000000','100000000','180','ловит зайцев');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('154','журавль ','2100000000','110000000','110000000','185','ловит лягушек');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('155','хомячек','2100000000','130000000','125000000','190','участвует в выставках ');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('156','калонг','2100000000','155000000','1500000000','195','редкий вид');
INSERT INTO `kolhoz_pet` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('157','норка','2100000000','200000000','200000000','200','приносит мех');

CREATE TABLE `kolhoz_petground` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_pet` int DEFAULT '0',
  `time` int DEFAULT '0',
  `time_money` int DEFAULT '0',
  `level` int DEFAULT '1',
  `time_money2` int DEFAULT '0',
  `time_rf` int DEFAULT '0',
  `last_rf` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_pet` (`id_pet`),
  KEY `level` (`level`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_plant` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `money` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('5','Укроп.Гмо.','10','300','1','2700','12','120','1');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('6','Петрушка','10','40','1','2700','13','120','1');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('7','Лук','20','20','1','6480','27','120','2');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('8','Хрен','20','80','1','23520','50','120','2');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('9','Мята','30','30','1','9360','42','120','3');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('10','Редис','30','120','1','34920','82','120','3');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('11','Капуста','40','100','3','12240','58','120','4');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('12','Базилик','40','160','3','46320','120','120','4');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('13','Морковь','50','50','3','15120','74','120','5');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('14','Свекла','50','200','3','57720','162','120','5');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('15','Щавель','60','60','4','18000','92','120','6');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('16','Картофель','60','240','4','69120','208','120','6');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('17','Горох','70','70','4','20880','111','120','7');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('18','Перец','70','280','4','80520','258','120','7');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('19','Томат','80','80','6','23760','130','120','8');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('20','Сельдерей','80','320','6','93600','312','120','8');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('21','Брокколи','90','90','6','26640','150','120','9');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('22','Огурец','90','360','6','105600','370','120','9');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('23','Кабачок','100','100','8','29520','171','180','10');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('24','Клубника','100','400','8','115200','432','180','10');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('25','Фасоль','110','110','8','32400','193','180','11');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('26','Баклажан','110','440','8','126000','498','180','11');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('27','Тыква','120','120','6','35280','216','180','12');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('28','Арбуз','120','480','6','136800','567','180','12');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('29','Чеснок','130','130','10','38160','239','180','13');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('31','Спаржа','130','520','10','147600','639','180','13');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('32','Кукуруза','140','140','7','38880','263','180','14');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('33','Патиссон','140','560','7','162000','716','180','14');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('34','Чили','150','150','7','43920','288','180','15');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('35','Дыня','150','600','7','172800','795','180','15');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('36','Ежевика','160','160','13','46800','313','180','16');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('37','Яблоко','160','640','13','183600','878','180','16');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('38','Крыжовник','170','170','13','49680','339','180','17');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('39','Груша','170','680','13','194400','965','180','17');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('40','Виноград','180','180','14','52560','366','180','18');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('41','Бананы','180','720','14','205200','1054','180','18');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('42','Малина','190','190','14','55440','393','180','19');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('43','Грибы','190','760','14','216000','1149','180','19');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('44','Вишня','200','200','13','58320','422','240','20');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('45','Подсолнух','200','800','13','230400','1243','240','20');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('46','Анютины Глазки','210','210','18','61200','451','240','21');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('47','Гибискусы','220','880','13','252000','1446','240','22');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('48','Ландыши','230','230','17','66960','510','240','23');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('49','Колокольчики','240','960','19','273600','1660','240','24');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('50','Тюльпаны','250','250','17','94320','573','240','25');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('51','Лилии','260','1040','22','298800','1888','240','26');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('52','Гвоздики','270','270','22','78480','638','240','27');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('53','Ромашки','280','1120','27','320400','2127','240','28');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('54','Маки','290','290','27','84240','706','240','29');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('55','Розы','300','1200','26','342000','2379','300','30');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('56','Арахис','310','310','27','90000','776','300','31');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('57','Миндаль','320','1280','27','367200','2643','300','32');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('58','Фундук','330','330','27','97200','849','300','33');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('59','Кедровый орех','340','1360','29','388800','2919','300','34');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('60','Кокос','350','350','27','100800','924','300','35');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('61','Лимон','500','2000','30','435600','2600','300','36');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('62','Смородина','500','1500','30','165600','1125','300','37');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('63','Слива','600','2500','30','464400','2700','300','37');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('64','Облепиха','600','2000','30','176400','1000','300','38');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('65','Персик','400','3500','30','507600','2800','300','38');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('66','Черника','480','2500','30','198000','870','300','38');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('67','Абрикос','39','5000','30','554400','2900','300','39');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('68','Брусника','450','3500','30','219600','850','300','39');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('69','Апельсин','460','7000','30','615600','3500','1200','40');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('70','Гранат','470','5000','30','248400','950','1200','40');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('72','Финики','510','10000','30','835200','3000','1260','41');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('73','Хурма','520','8000','30','338400','2000','1260','42');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('74','Киви','530','15000','30','928800','6000','1320','43');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('75','Манго','540','12000','30','399600','3000','1320','44');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('76','Айва','550','25000','30','1044000','10000','1380','45');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('77','Барбарис','560','15000','30','432000','4000','1380','46');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('78','Ирис','570','28000','30','1080000','11000','1380','46');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('79','Календула','580','18000','30','468000','5000','1440','47');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('80','Крапива','590','31000','30','1116000','12000','1440','47');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('81','Кувшинка','600','21000','30','504000','6000','1440','48');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('82','Одуванчик','610','33000','30','1152000','13000','1440','48');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('83','Подорожник','620','24000','30','540000','7000','1500','49');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('84','Сирень','630','36000','30','1188000','14000','1500','49');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('85','Василёк','640','27000','30','576000','8000','1500','50');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('86','Женьшень','650','40000','30','1224000','15000','1500','50');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('87','Гречиха','700','44000','30','1368000','16000','1560','51');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('88','Шампиньоны','750','30000','30','624000','9000','1560','52');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('89','Ананас','800','48000','40','1410000','17000','1560','53');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('90','Наранхилла','850','33000','40','711000','10000','1620','54');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('91','Пепино','900','52000','50','1548000','18000','1620','55');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('92','Пшеница','910','33500','50','768000','10500','1620','56');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('93','Рожь','920','56000','50','1590000','19000','1680','57');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('94','Овес','950','36000','50','816000','11000','1680','58');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('286','адская тыква','200','200','18','600','451','240','21');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('287','дикая тыква','300','300','25','840','780','300','31');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('288','злая тыква','500','10100','35','834000','3000','1200','41');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('289','зомботыква','710','44100','37','1367400','16100','1500','51');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('290','тыква в шоке','1000','50000','55','822000','11100','1620','59');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('291','грустная тыква','30000','60000','57','828000','14000','1800','60');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('293','тыква крик','100000','400000','60','870000','25000','2100','80');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('294','тыква пофигистка','200000','1000000','65','900000','30000','2100','90');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('295','тыква джек','40000','100000','59','840000','24000','2100','70');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('297','Маракуя','60000','2000000','60','876000','621500','3600','100');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('298','Авокадо','700000','5000000','70','1200000','70000','2100','105');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('299','Дицентра','900000','9000000','90','1500000','90000','2100','110');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('300','Сон трава','950000','9500000','95','1800000','95000','2100','115');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('301','Бархатцы','1000000','10000000','100','2100000','100000','2100','120');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('302','Лаванда','1000000','10000000','100','900000','100000','2100','125');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('303','Лаванда','1500000','15000000','150','900000','150000','2100','130');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('304','Фиксия','2000000','20000000','200','900000','200000','2100','135');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('305','Зверобой','2500000','25000000','250','900000','250000','2100','140');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('306','Авокадо','3000000','30000000','300','1020000','270000','2100','145');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('307','Конопелька','40000000','50000000','40','216000','15000','300','145');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('308','подснежник','3500000','40000000','350','1200000','300000','2400','150');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('309','фиалка','4000000','60000000','400','1500000','350000','2520','155');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('310','липа','4500000','70000000','400','1800000','400000','2640','160');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('311','ананас','5000000','80000000','500','2100000','500000','2760','165');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('312','Царь Растений ','8888888','100000000','1000','3000000','777777','3000','170');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('313','личи','7000000','105000000','700','3300000','650000','2700','173');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('314','томарил','8000000','110000000','800','3420000','750000','2700','175');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('315','мангустин','8500000','115000000','900','3600000','850000','3000','180');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('316','колокольчик','9000000','120000000','1000','3900000','950000','3000','185');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('317','кадапул','950000','130000000','1100','4080000','1000000','3000','190');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('318','лайм','10000000','150000000','1300','4200000','1200000','3120','195');
INSERT INTO `kolhoz_plant` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('319','клевер на удачу ','11000000','2147483647','1450','4500000','2000000','900','200');

CREATE TABLE `kolhoz_plant2` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `rubies` int DEFAULT '0',
  `time_soil2` int DEFAULT '0',
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('277','Кукуруза в маринаде','120','5450','1','17000','125','0','35');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('278','Ореховая настойка','122','5550','1','17300','127','0','35');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('279','Капусты с травами','124','5650','1','17600','130','0','35');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('280','Пикантные кабачки','126','5750','1','17900','129','0','35');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('281','Варенье из моркови ','128','5850','1','18200','131','0','36');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('282','Ликёр из гвоздик','130','5950','1','18500','135','0','36');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('283','Салат с фасолью','132','6050','1','18800','136','0','39');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('284','Арбузно-вишнёвый напиток ','134','6150','1','19100','138','0','39');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('285','Вишнёвый ликёр ','136','6250','1','29400','147','0','39');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('286','Тыквенное пюре','138','6350','1','197000','150','0','40');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('287','Маринованная капуста ','140','6450','1','20000','155','0','40');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('288','Ликёр из ежевики','142','6550','1','20300','149','0','42');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('289','Кокосовый джем','144','6650','1','20600','151','0','42');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('290','Варенье из смородины','146','6750','1','30900','155','0','42');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('291','Настойка от Михалыча','148','6850','1','31200','160','0','42');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('292','Салат из тыквы и яблок','150','6950','1','2150000','190','0','44');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('293','Морс облепиховый','152','70500','1','3180000','224','0','44');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('294','Цукаты из слив ','154','71500','1','22100','170','0','46');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('295','Сливянка ','156','7250','1','22400','171','0','46');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('296','Черничная наливка ','158','7350','1','227000','181','0','46');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('297','Повидло персиковое','160','7450','1','33000','180','0','46');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('299','Варенье из брусники ','164','7650','1','23600','176','0','47');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('300','Абрикосовый ликёр ','166','7750','1','23900','180','0','47');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('301','Повидло бруснично- черничное','168','7850','1','24200','181','0','49');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('302','Настойка фруктовая ','170','7950','1','745000','200','0','49');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('303','Ликер на гранатах ','172','8050','1','24800','180','0','49');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('305','Салат Тропикана ','176','8250','1','25400','190','0','50');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('306','Коктейль Мартини оранж','178','8350','1','25700','190','0','50');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('307','Салат Черная роза','180','8450','1','26000','200','0','50');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('308','Желе из хурмы','182','8550','1','26300','196','0','50');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('310','Парфе из киви','186','8750','1','26900','275','0','51');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('311','Джем из киви','188','8850','1','27200','278','0','51');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('312','Зелёненькое варенье','190','8950','1','27500','281','0','51');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('313','Мартини из киви','192','9050','1','27800','284','0','51');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('314','Крюшон из дыни','194','9150','1','28100','287','0','53');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('315','Салат из манго и дыни','196','9250','1','28400','290','0','53');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('316','Варенье из айвы','198','9350','1','28700','293','0','54');
INSERT INTO `kolhoz_plant2` (`id`,`name`,`cena`,`rating`,`count`,`time`,`rubies`,`time_soil2`,`level`) VALUES ('317','Повидло из перца по-венгерски','200','9450','1','29000','296','0','55');

CREATE TABLE `kolhoz_plant_sh` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `money` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('1','Сапфир','1000','100','1','86400','6200','300','30');
INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('2','Аметист','2000','200','1','90000','12400','300','40');
INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('3','Изумруд','3000','300','1','100000','18600','300','45');
INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('4','Топаз','4000','400','1','115000','24800','300','50');
INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('5','Опал','5000','500','1','129600','31000','300','55');
INSERT INTO `kolhoz_plant_sh` (`id`,`name`,`cena`,`rating`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('6','Рубин','6000','600','1','172800','43200','300','60');

CREATE TABLE `kolhoz_polka2` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant2` int DEFAULT '0',
  `soil2` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water2` int DEFAULT '0',
  `time_soil2` int DEFAULT '0',
  `cultivator2` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_plant2` (`id_plant2`),
  KEY `time` (`time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_pond` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT '0',
  `soil` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `cultivator` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`,`id_plant`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_quarry3` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `money` int DEFAULT '0',
  `time_soil2` int DEFAULT '0',
  `level` int DEFAULT '1',
  `image` int DEFAULT '0',
  `fish` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_smiles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1000) DEFAULT NULL,
  `img` varchar(1000) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('2',':),:-),))','ulibka.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('3',';),;-)','podmig.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('4',':(,:-(','grust.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('5',':D,:-D','zubi.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('6',':*,:-*','kiss.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('7',':P,:-P','yazik.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('8','8-)','krutoi.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('9','@--,.роза.,--@','rose.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('10',':[,:-[','smushen.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('11',':v,:в','v.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('12','.хз.','zayac.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('13','.согласен.','agree.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('14','.браво.','bravo.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('15','.танц.','dance.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('16','.руки.','hands.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('17','.супер.','super.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('18','.гордо.','beee.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('19',':o,:-o','ohmy.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('20','.спит.','lazy2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('21',':s','sleep.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('22','.ангел.','angel2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('23','.бан.','ban.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('24','.череп.','cherep.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('25','.чит.','chit3.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('26','.дразнит.','draznilka.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('27','.дружба.','druzhba.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('28','.фу.','fuu.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('29','.глаза.','glaza.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('30','.гы.','gy.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('31','.помогите.','helpme.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('32','.идея.','idea.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('33','.кофе.','kofe.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('34','.мат.','mat.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('35','.мда.','mda.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('36','.спам.','Moder1.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('37','.ор.','or.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('38','.плак.','plak.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('39','.правила.','pravila.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('40','.пс.','ps.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('41','.ржу.','rzhu.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('42','.смерть.','skosoj.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('43','.сорри.','sorri.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('44','.вопрос.','vopros.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('45','.злой.','zloj.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('50','.алергия.','alergiya.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('51','.алкаш.','alkash.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('52','.алкаши.','alkawi.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('53','.апл.','apl.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('54','.bye.','baj.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('55','.бокалы.','bokaly.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('56','.бомба.','bomba.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('57','.целует.','celuet.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('58','.чмок.','chmok.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('59','.чмок2.','chmok2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('60','.циклоп.','ciklop.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('61','.ципа.','cipa.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('62','.деньваренья.','denvarenya.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('63','.доволен.','dovolen.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('64','.феминистка.','feministka.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('65','.флешка.','fleshka.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('66','.флирт.','flirt.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('67','.франк.','frankie.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('68','.глазавглаза.','glazavglaza.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('69','.хм.','hm.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('70','.идиот.','idiot.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('71','.идиот2.','idiot2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('72','.инлав.','inlav.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('73','.инлове.','inlove.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('74','.качели.','kacheli.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('75','.катает.','kataet.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('77','.кисс1.','kiss1.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('78','.кисс2.','kiss2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('79','.кисс3.','kissyou.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('80','.клёва.','kleva.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('81','.кот.','kot.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('82','.кружит.','kruzhit.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('83','.кушает.','kushaet.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('84','.кушает2.','kushaet2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('85','.леденец.','ledenec.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('86','.лось.','los.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('87','.лове.','love.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('88','.молодожоны.','molozhody.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('89','.морожено.','morozheno.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('90','.нанебе.','nanebe.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('91','.нанебе2.','nanebe2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('92','.нарик.','nark.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('93','.ненадо.','nenado.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('94','.ёлка.','newyear.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('95','.нравиться.','nravitsya.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('96','.обида.','obida.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('97','.обстену.','obstenu.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('98','.ок.','ok.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('99','.открыл.','otkril.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('100','.ошибка.','owibochka.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('101','.печенье.','pechenka2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('102','.пишу.','piwu.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('103','.поклон.','poklon.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('104','.пиво.','popivu2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('105','.попопе.','popope.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('106','.первшаг.','pwag.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('107','.санта.','santa2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('108','.счастливы.','schastlivye.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('109','.секс.','seks.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('110','.секс2.','seks2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('114','.серенада.','serenada.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('115','.снегурка.','snegur.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('116','.снегурка2.','snegur2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('119','.сромашкой.','sromashkoy.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('120','.стоп.','stop.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('121','.суицид.','suicid2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('122','.сумас.','sumas.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('123','.сумас2.','sumas2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('124','.танцует.','tancuyut.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('125','.тормоз.','tormoz.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('126','.вампир.','vampir.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('127','.ведьма.','vedqma.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('128','.вишня.','vischnya.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('129','.привед.','vsempr.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('130','.вт.','vt.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('131','.выпил.','vypil.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('132','.да.','yes.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('133','.замерзла.','zamerzla.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('134','.заруки.','zaruki.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('135','.жарит.','zharit.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('136','.жопа.','zhopa.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('137','.сорри.','sorri.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('138','.плак.','plaksa.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('139','.плак2.','plachet2.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('140','.нагло.','naglo.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('141','.синрубин.','almaz.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('142','.красрубин.','ruby.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('143','.монета.','money.png');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('144','.кисс.','kiss.gif');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('145','sss.php','sss.php');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('146','../../sss.php','sss.php');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('147','.htaccess','.htaccess');
INSERT INTO `kolhoz_smiles` (`id`,`name`,`img`) VALUES ('148','sbs.php','sbs.php');

CREATE TABLE `kolhoz_soil` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('1','Торф','1','10','2100','1');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('2','Компост','50','15','7200','7');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('3','Азот','200','25','21600','15');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('4','Сульфат','500','50','32400','20');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('5','Суперфосфат','2000','200','32400','25');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('6','Коровяк','21000','500','86400','15');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('7','Биоплант','30000','1500','172800','40');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('8','Магнезит','10000','350','54000','35');
INSERT INTO `kolhoz_soil` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('9','Элитное','35000','25000','324000','56');

CREATE TABLE `kolhoz_soil2` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('1','Торф','1','5','1800','1');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('2','Компост','50','10','7200','7');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('3','Азот','200','20','21600','15');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('4','Сульфат','500','50','32400','20');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('5','Суперфосфат','2000','200','32400','25');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('6','Коровяк','21000','500','86400','15');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('7','Биоплант','30000','1500','172800','40');
INSERT INTO `kolhoz_soil2` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('8','Магнезит','10000','350','54000','35');

CREATE TABLE `kolhoz_soil_sh` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_soil_sh` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('1','Гамбургер','30000','5000','43200','30');
INSERT INTO `kolhoz_soil_sh` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('2','Плов','50000','10000','86400','40');
INSERT INTO `kolhoz_soil_sh` (`id`,`name`,`cena`,`rating`,`time`,`level`) VALUES ('3','Борщ','100000','15000','129600','50');

CREATE TABLE `kolhoz_storage3` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant2` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  `fish` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_ter` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant2` int DEFAULT '0',
  `soil2` enum('0','1') DEFAULT '0',
  `time` int DEFAULT '0',
  `time_water2` int DEFAULT '0',
  `time_soil2` int DEFAULT '0',
  `bomb` enum('0','1') DEFAULT '0',
  `first` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_tikets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` varchar(5000) NOT NULL,
  `id_who` varchar(5000) NOT NULL,
  `msg` varchar(5000) NOT NULL,
  `msg_otvet` varchar(5000) NOT NULL,
  `read` varchar(5000) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `kolhoz_tree` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(1000) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `money` int DEFAULT '0',
  `rating` varchar(1000) DEFAULT '0',
  `level` int DEFAULT '1',
  `work` varchar(1000) DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('1','Абрикос','1000000','10000','30000','20','Приносит абрикосы');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('2','Груша','200000','50000','40000','22','Приносит груши');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('3','Яблоня','400000','100000','45000','24','Приносит яблоки');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('4','Лимон','800000','150000','50000','26','приносит лимоны');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('5','Гранат','1600000','200000','65000','28','Приносит плоды граната');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('7','Черешня','3000000','250000','72000','30','приносит черешню');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('8','Нектарин','6000000','300000','80000','32','Приносит нектаринки');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('9','Орех','12500000','400000','85000','34','Приносит орехи');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('10','Слива','25000000','500000','93000','36','Приносит сливы');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('11','Вишня','50000000','600000','100000','38','Приносит вишню');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('12','Алыча','100000000','700000','110000','40','Приносит алычу');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('14','Фундук','150000000','800000','150000','42','Приносит фундук');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('15','Липа','200000000','900000','180000','44','Производство чая');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('16','Айва','250000000','1000000','220000','46','Приносит айву');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('17','Шелковица','300000000','1200000','280000','48','Приносит шелковицу');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('18','Персик','350000000','1500000','350000','50','Приносит персики');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('20','белая смородина','400000000','2000000','400000','52','Приносит белую смородину');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('21','красная смородина','450000000','2500000','450000','54','Приносит красную смородину');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('22','Красный крыжовник','500000000','3000000','500000','56','приносит крыжовник');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('23','Личи','550000000','3500000','590000','58','Приносит плоды личи');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('24','Рябинa','600000000','4000000','620000','60','Приносит рябинки');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('25','Сирень','650000000','4500000','680000','62','Производит духи');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('26','Черёмуха','700000000','5000000','750000','64','Приносит ягоды черемухи');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('27','Кедр','750000000','5500000','800000','66','Приносит орех');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('28','Дуб','800000000','6000000','900000','68','Приносит желудь');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('29','Кофе','900000000','6500000','1000000','70','Приносит зерна кофе');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('30','Синий виноград','950000000','7000000','1200000','72','Производство вина');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('31','Инжир','1000000000','7500000','900000','74','Приносит плоды инжира');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('32','Mанго','1600000000','8000000','950000','76','Приносит манго');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('33','Хлебное дерево','21474836','8500000','1000000','78','Производство хлеба');
INSERT INTO `kolhoz_tree` (`id`,`name`,`cena`,`money`,`rating`,`level`,`work`) VALUES ('34','Кокос','1300000000','9000000','2000000','80','Приносит кокос');

CREATE TABLE `kolhoz_treeground` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_pet` int DEFAULT '0',
  `time` int DEFAULT '0',
  `time_money` int DEFAULT '0',
  `level` int DEFAULT '1',
  `time_money2` int DEFAULT '0',
  `time_rf` int DEFAULT '0',
  `last_rf` int DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `id_user` (`id_user`),
  KEY `id_pet` (`id_pet`),
  KEY `level` (`level`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_user` (
  `id` int NOT NULL AUTO_INCREMENT,
  `search_accelerator` int NOT NULL,
  `nick` varchar(16) DEFAULT NULL,
  `ip` varchar(15) DEFAULT NULL,
  `rating` varchar(32) NOT NULL DEFAULT '0',
  `password` varchar(32) DEFAULT NULL,
  `money` varchar(70) DEFAULT '0',
  `rubies` varchar(70) DEFAULT '0',
  `euro` bigint NOT NULL,
  `level` int DEFAULT '1',
  `diamond` int NOT NULL,
  `color_nick` varchar(15) NOT NULL,
  `elysium_open` int NOT NULL,
  `almaznaya_time` int NOT NULL,
  `plat_rol` varchar(20) NOT NULL,
  `plat_rol_time` int NOT NULL,
  `euro_bank_lev` int NOT NULL,
  `euro_bank_time` int NOT NULL,
  `dostig` int DEFAULT '0',
  `tehnika` int DEFAULT '0',
  `time` int DEFAULT '0',
  `last_plant` int DEFAULT '0',
  `last_soil` int DEFAULT '0',
  `conveyor` int DEFAULT '0',
  `cultivator` int DEFAULT '0',
  `cultivator_all2` int DEFAULT NULL,
  `fooder` int DEFAULT '0',
  `flowerbed` int DEFAULT '0',
  `harvester` int DEFAULT '0',
  `hydropinics_time` int DEFAULT NULL,
  `hydropinics_type` int DEFAULT NULL,
  `irregate` int DEFAULT '0',
  `scarecrow_time` int DEFAULT '0',
  `scarecrow_day` int DEFAULT '0',
  `seeder` int DEFAULT '0',
  `soiler` int DEFAULT '0',
  `time_obmen` int DEFAULT '0',
  `time_start` int DEFAULT '0',
  `time_shmel` int DEFAULT '0',
  `time_yastreb` int DEFAULT '0',
  `time_drakon` int DEFAULT '0',
  `sadovod` int DEFAULT '0',
  `vodoley` int DEFAULT '0',
  `agronom` int DEFAULT '0',
  `botanik` int DEFAULT '0',
  `kormer` int DEFAULT '0',
  `pugach` int DEFAULT '0',
  `tdlevel` int DEFAULT '0',
  `sdlevel` int DEFAULT '0',
  `vdlevel` int DEFAULT '0',
  `gdlevel` int DEFAULT '0',
  `bdlevel` int DEFAULT '0',
  `pdlevel` int DEFAULT '0',
  `ppdlevel` int DEFAULT '0',
  `kdlevel` int DEFAULT '0',
  `agdlevel` int DEFAULT '0',
  `pgdlevel` int DEFAULT '0',
  `time_cp` int DEFAULT '0',
  `count_cp` int DEFAULT '0',
  `status` enum('0','1','2','3','4','10') NOT NULL,
  `date_last` int DEFAULT '0',
  `umoney` bigint DEFAULT '0',
  `goscomp` enum('0','1') DEFAULT '0',
  `goscomp_plant` int DEFAULT '0',
  `goscomp_time` int DEFAULT NULL,
  `expdouble` enum('Mon','Tue','Wed','Thu','Fri','Sat','Sun') DEFAULT NULL,
  `pol` enum('0','1') DEFAULT '1',
  `email` varchar(50) DEFAULT NULL,
  `name` varchar(50) DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `date` varchar(10) DEFAULT NULL,
  `contacts` varchar(50) DEFAULT NULL,
  `autologin` varchar(32) DEFAULT NULL,
  `time_support` int DEFAULT NULL,
  `browser` varchar(1024) DEFAULT NULL,
  `last_plant2` int NOT NULL,
  `harvester2` int NOT NULL,
  `last_soil2` int NOT NULL,
  `cultivator2` int NOT NULL,
  `pkey` int NOT NULL,
  `ank_mails` set('1','2','3') DEFAULT '1',
  `gorod_brak` varchar(32) NOT NULL,
  `conveyor2` int DEFAULT '0',
  `seeder2` int DEFAULT '0',
  `fooder2` int DEFAULT '0',
  `almaz` bigint DEFAULT '0',
  `status_icon` int NOT NULL,
  `on` varchar(32) NOT NULL,
  `ona` varchar(32) NOT NULL,
  `onyes` varchar(3) NOT NULL,
  `onayes` varchar(3) NOT NULL,
  `avtor` varchar(32) NOT NULL,
  `dostup` enum('0','1') DEFAULT '0',
  `cook_mas` int DEFAULT '0',
  `conveyor3` int DEFAULT '0',
  `seeder3` int DEFAULT '0',
  `catchfish` int DEFAULT '0',
  `last_fish` int DEFAULT '0',
  `last_korm` int DEFAULT '0',
  `time_fp` int DEFAULT '0',
  `dog_time` int DEFAULT '0',
  `id_fish` int DEFAULT '0',
  `sponder` int DEFAULT '0',
  `theme` int DEFAULT '0',
  `inkubator` int DEFAULT '0',
  `iconka` int DEFAULT '0',
  `ikonka` varchar(20) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `refi` int DEFAULT '0',
  `count_ref` int DEFAULT '0',
  `mslevel` int DEFAULT '0',
  `master` int DEFAULT '0',
  `brak` varchar(30) NOT NULL,
  `famil` varchar(30) NOT NULL,
  `strana` varchar(30) NOT NULL,
  `icq` varchar(30) NOT NULL,
  `skype` varchar(30) NOT NULL,
  `obo` varchar(100) NOT NULL,
  `id_prig` int DEFAULT '0',
  `arena1` varchar(32) NOT NULL DEFAULT '0',
  `arena2` varchar(32) NOT NULL DEFAULT '0',
  `arena3` varchar(32) NOT NULL,
  `arena4` varchar(32) NOT NULL,
  `arena5` varchar(32) NOT NULL,
  `arena_win` varchar(32) NOT NULL,
  `arena2max` varchar(32) NOT NULL,
  `arena2time` varchar(32) NOT NULL,
  `gardener` varchar(32) NOT NULL,
  `garden_time` varchar(11) NOT NULL,
  `vetriak_time` int DEFAULT '0',
  `vetriak_day` int DEFAULT '0',
  `zkl` int DEFAULT '0',
  `ptime` int DEFAULT '0',
  `last_plant_sh` int DEFAULT '0',
  `last_soil_sh` int DEFAULT '0',
  `cultivator_sh` int DEFAULT '0',
  `harvester_sh` int DEFAULT '0',
  `irregate_sh` int DEFAULT '0',
  `seeder_sh` int DEFAULT '0',
  `soiler_sh` int DEFAULT '0',
  `last_plant_f` int NOT NULL DEFAULT '0',
  `last_soil_f` int NOT NULL DEFAULT '0',
  `cultivator_f` int NOT NULL DEFAULT '0',
  `harvester_f` int NOT NULL DEFAULT '0',
  `irregate_f` int NOT NULL DEFAULT '0',
  `seeder_f` int NOT NULL DEFAULT '0',
  `soiler_f` int NOT NULL DEFAULT '0',
  `sh_time` int DEFAULT '0',
  `sv` int DEFAULT '0',
  `verh` int DEFAULT '0',
  `rvy` int DEFAULT '0',
  `rpr` int DEFAULT '0',
  `rna` int DEFAULT '0',
  `ktime` int DEFAULT '0',
  `ruba` int DEFAULT '0',
  `rtime` int DEFAULT '0',
  `ydochka` varchar(256) DEFAULT 'Выбрать',
  `nazhivka` varchar(256) DEFAULT 'Выбрать',
  `prikormka` varchar(256) DEFAULT 'Выбрать',
  `tnpr` int DEFAULT '0',
  `tnna` int DEFAULT '0',
  `double_res` int NOT NULL DEFAULT '0',
  `read_obyv` varchar(32) NOT NULL,
  `poluch_podarok` varchar(30) NOT NULL,
  `public_mail` varchar(30) NOT NULL,
  `mail_not_shit` varchar(30) NOT NULL,
  `sh_myfarm_komp` int NOT NULL,
  `panel` enum('1','0') DEFAULT '0',
  `polosa` enum('1','0') DEFAULT '0',
  `panelverh` enum('1','0') DEFAULT '0',
  `med` int DEFAULT '0',
  `new_chat` enum('0','1') DEFAULT '0',
  `new_selsovet` enum('0','1') DEFAULT '1',
  `trofim` varchar(32) NOT NULL,
  `trofim_time` varchar(32) NOT NULL,
  `workman` varchar(32) NOT NULL,
  `workman_time` varchar(32) NOT NULL,
  `mypet` varchar(30) NOT NULL,
  `nick_pet` varchar(1024) DEFAULT NULL,
  `mypet_time` varchar(1024) DEFAULT NULL,
  `rating_pet` varchar(32) DEFAULT NULL,
  `cherv` varchar(32) NOT NULL,
  `drot` varchar(32) NOT NULL,
  `puly` varchar(32) NOT NULL,
  `pulym` varchar(32) NOT NULL,
  `timepodarok` varchar(10) NOT NULL,
  `podarok` varchar(10) NOT NULL,
  `pod` varchar(10) NOT NULL,
  `lab_m` varchar(32) NOT NULL,
  `lab_o` varchar(32) NOT NULL,
  `lab_t` varchar(32) NOT NULL,
  `house` varchar(30) NOT NULL,
  `board` varchar(30) NOT NULL,
  `brick` varchar(30) NOT NULL,
  `nail` varchar(30) NOT NULL,
  `voilok` varchar(30) NOT NULL,
  `tel` varchar(30) NOT NULL,
  `chat_read` int NOT NULL DEFAULT '0',
  UNIQUE KEY `id` (`id`),
  KEY `level` (`level`),
  KEY `date_last` (`date_last`),
  KEY `search_accelerator` (`search_accelerator`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_vin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL,
  `product` int NOT NULL,
  `acceleration` int NOT NULL,
  `start_time` int NOT NULL,
  `end_time` int NOT NULL,
  `results` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_user` (`id_user`),
  KEY `product` (`product`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_warehouse` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  `fish` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `count` (`count`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_warehouse_f` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  `fish` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `count` (`count`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_warehouse_sh` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int DEFAULT NULL,
  `id_plant` int DEFAULT NULL,
  `count` int DEFAULT '0',
  `arena` enum('0','1') DEFAULT '0',
  `fish` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `kolhoz_works` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(500) DEFAULT NULL,
  `work` varchar(1024) DEFAULT NULL,
  `cena` int DEFAULT '0',
  `rating` int DEFAULT '0',
  `master` int DEFAULT '0',
  `count` int DEFAULT '0',
  `time` int DEFAULT NULL,
  `money` int DEFAULT '0',
  `time_soil` int DEFAULT '0',
  `level` int DEFAULT '1',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('1','Починка крана','Тут у Кузьмича кран сломался, говорит, что заплатит за починку. Интересно, откуда у него деньги?','14','100','1','22','1980','40000','0','25');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('2','Дрова','Бабе Любе нужны дрова для бани. Поможешь?','28','1500','1','240000','6000','80000','0','26');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('3','Конура','Бедный пес Барбос совсем без дома! Ты обязан помочь ему!','57','3000','1','32000','10020','160000','60','27');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('5','Продажа топоров','Займись бизнесом, тут мужики в лес собрались! Мож удасться продать пару топоров. ','72','4000','2','0','11400','200000','0','28');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('6','Починка ЗИЛа','Тут у Председателя сломался ЗИЛ. У него денег немало, заплатит.','108','6000','2','0','14400','300000','0','29');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('7','Трава','У тебя на дворе трава заросла! Того гляди, весь дом накроет. Коси ее!','144','8000','3','0','17700','400000','0','30');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('8','Замена','Ветеринара бык на рога взял! Надо заменить его(ветеринара:-D) и сделать укол коровам!','180','15000','1','0','19800','500580','0','32');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('9','Женское дело','Мыть посуду - женское дело? Кто сказал? Не забудь резиновые перчатки.','216','30312','1','0','30000','600200','0','34');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('10','Очистить загоны','Твоих загонах полно навоза! Скорей берись за дело, иначе звери сбегут, а это не есть хорошо.','360','50600','2','1','36000','1000000','0','36');
INSERT INTO `kolhoz_works` (`id`,`name`,`work`,`cena`,`rating`,`master`,`count`,`time`,`money`,`time_soil`,`level`) VALUES ('11','Шитье штор','Заказали тебе шторы сшить,да поскорее. Беги за материалом и приступай,а то клиент уйдет.','100','900000','0','1','47340','1000000000','0','43');

CREATE TABLE `lotery_test` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usr` int NOT NULL,
  `old_rat` bigint NOT NULL,
  `rat` int NOT NULL,
  `start` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COMMENT='Тестовая таблица для рейтинга @daskams';

CREATE TABLE `mesto` (
  `id` int NOT NULL AUTO_INCREMENT,
  `usr` varchar(10) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `place` varchar(30) CHARACTER SET utf8mb3 COLLATE utf8mb3_unicode_ci NOT NULL,
  `city` int NOT NULL,
  `x` int NOT NULL,
  `y` int NOT NULL,
  `towers` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `obyv` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `opis` varchar(10000) NOT NULL,
  `id_user` varchar(32) NOT NULL,
  `ssylka` varchar(1000) NOT NULL,
  `dostup` varchar(32) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `oxota` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ids` int NOT NULL,
  `time_s` int NOT NULL,
  `date_r` int NOT NULL,
  `lok` enum('1','2','3') NOT NULL DEFAULT '1',
  `zver_a` bigint NOT NULL,
  `zver_b` bigint NOT NULL,
  `zver_c` bigint NOT NULL,
  `zver_d` bigint NOT NULL,
  `zver_e` bigint NOT NULL,
  `zver_f` bigint NOT NULL,
  `zvereu_ubito` bigint NOT NULL,
  `patron` int NOT NULL DEFAULT '10',
  `zver_h` bigint NOT NULL,
  `zver_i` bigint NOT NULL,
  `zver_j` bigint NOT NULL,
  `time` bigint NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `sheeps` (
  `id_user` int DEFAULT '0',
  `time_water` int DEFAULT '0',
  `time_cut` int DEFAULT '0',
  `time_feed` int DEFAULT '0',
  `sheep` int DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `spam` (
  `id` int NOT NULL AUTO_INCREMENT,
  `na` varchar(255) NOT NULL,
  `eto` varchar(255) NOT NULL,
  `act` int NOT NULL DEFAULT '0',
  `ban` int NOT NULL DEFAULT '0',
  `type` int NOT NULL DEFAULT '0',
  `ban_time` int NOT NULL DEFAULT '0',
  `spam_level` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `spam_list` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_user` int NOT NULL DEFAULT '0',
  `msg` varchar(255) NOT NULL,
  `msg_ban` varchar(255) NOT NULL,
  `ban` int NOT NULL DEFAULT '0',
  `type` int NOT NULL DEFAULT '0',
  `read` int NOT NULL DEFAULT '0',
  `ban_time` int NOT NULL DEFAULT '0',
  `spam_level` int NOT NULL DEFAULT '0',
  `spam_level_max` int NOT NULL DEFAULT '0',
  `time` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

CREATE TABLE `tmp_arena` (
  `id` int NOT NULL AUTO_INCREMENT,
  `oponent` varchar(255) NOT NULL,
  `usr` varchar(2255) NOT NULL,
  `time` varchar(255) NOT NULL,
  `losetime` varchar(255) NOT NULL,
  `step` varchar(255) NOT NULL,
  `protect` varchar(255) NOT NULL,
  `attack` varchar(255) NOT NULL,
  `id_user` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=cp1251;

CREATE TABLE `zags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date` bigint NOT NULL,
  `on` varchar(32) NOT NULL,
  `ona` varchar(32) NOT NULL,
  `onyes` varchar(3) NOT NULL,
  `onayes` varchar(3) NOT NULL,
  `avtor` varchar(32) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;

-- Поля профилей заданы синтетически, включая числовые varchar.
INSERT INTO `kolhoz_user` SET `id`=1,`search_accelerator`='0',`nick`='',`ip`='',`rating`='0',`password`='',`money`='0',`rubies`='0',`euro`='0',`level`='1',`diamond`='0',`color_nick`='',`elysium_open`='0',`almaznaya_time`='0',`plat_rol`='',`plat_rol_time`='0',`euro_bank_lev`='0',`euro_bank_time`='0',`dostig`='0',`tehnika`='0',`time`='0',`last_plant`='0',`last_soil`='0',`conveyor`='0',`cultivator`='0',`cultivator_all2`='0',`fooder`='0',`flowerbed`='0',`harvester`='0',`hydropinics_time`='0',`hydropinics_type`='0',`irregate`='0',`scarecrow_time`='0',`scarecrow_day`='0',`seeder`='0',`soiler`='0',`time_obmen`='0',`time_start`='0',`time_shmel`='0',`time_yastreb`='0',`time_drakon`='0',`sadovod`='0',`vodoley`='0',`agronom`='0',`botanik`='0',`kormer`='0',`pugach`='0',`tdlevel`='0',`sdlevel`='0',`vdlevel`='0',`gdlevel`='0',`bdlevel`='0',`pdlevel`='0',`ppdlevel`='0',`kdlevel`='0',`agdlevel`='0',`pgdlevel`='0',`time_cp`='0',`count_cp`='0',`status`='0',`date_last`='0',`umoney`='0',`goscomp`='0',`goscomp_plant`='0',`goscomp_time`='0',`expdouble`='Mon',`pol`='1',`email`='',`name`='',`city`='',`date`='',`contacts`='',`autologin`='',`time_support`='0',`browser`='',`last_plant2`='0',`harvester2`='0',`last_soil2`='0',`cultivator2`='0',`pkey`='0',`ank_mails`='1',`gorod_brak`='',`conveyor2`='0',`seeder2`='0',`fooder2`='0',`almaz`='0',`status_icon`='0',`on`='',`ona`='',`onyes`='',`onayes`='',`avtor`='',`dostup`='0',`cook_mas`='0',`conveyor3`='0',`seeder3`='0',`catchfish`='0',`last_fish`='0',`last_korm`='0',`time_fp`='0',`dog_time`='0',`id_fish`='0',`sponder`='0',`theme`='0',`inkubator`='0',`iconka`='0',`ikonka`='',`refi`='0',`count_ref`='0',`mslevel`='0',`master`='0',`brak`='',`famil`='',`strana`='',`icq`='',`skype`='',`obo`='',`id_prig`='0',`arena1`='0',`arena2`='0',`arena3`='',`arena4`='',`arena5`='',`arena_win`='',`arena2max`='',`arena2time`='',`gardener`='',`garden_time`='',`vetriak_time`='0',`vetriak_day`='0',`zkl`='0',`ptime`='0',`last_plant_sh`='0',`last_soil_sh`='0',`cultivator_sh`='0',`harvester_sh`='0',`irregate_sh`='0',`seeder_sh`='0',`soiler_sh`='0',`last_plant_f`='0',`last_soil_f`='0',`cultivator_f`='0',`harvester_f`='0',`irregate_f`='0',`seeder_f`='0',`soiler_f`='0',`sh_time`='0',`sv`='0',`verh`='0',`rvy`='0',`rpr`='0',`rna`='0',`ktime`='0',`ruba`='0',`rtime`='0',`ydochka`='Выбрать',`nazhivka`='Выбрать',`prikormka`='Выбрать',`tnpr`='0',`tnna`='0',`double_res`='0',`read_obyv`='',`poluch_podarok`='',`public_mail`='',`mail_not_shit`='',`sh_myfarm_komp`='0',`panel`='0',`polosa`='0',`panelverh`='0',`med`='0',`new_chat`='0',`new_selsovet`='1',`trofim`='',`trofim_time`='',`workman`='',`workman_time`='',`mypet`='',`nick_pet`='',`mypet_time`='',`rating_pet`='',`cherv`='',`drot`='',`puly`='',`pulym`='',`timepodarok`='',`podarok`='',`pod`='',`lab_m`='',`lab_o`='',`lab_t`='',`house`='',`board`='',`brick`='',`nail`='',`voilok`='',`tel`='',`chat_read`='0';
INSERT INTO `kolhoz_user` SET `id`=2,`search_accelerator`='0',`nick`='',`ip`='',`rating`='0',`password`='',`money`='0',`rubies`='0',`euro`='0',`level`='1',`diamond`='0',`color_nick`='',`elysium_open`='0',`almaznaya_time`='0',`plat_rol`='',`plat_rol_time`='0',`euro_bank_lev`='0',`euro_bank_time`='0',`dostig`='0',`tehnika`='0',`time`='0',`last_plant`='0',`last_soil`='0',`conveyor`='0',`cultivator`='0',`cultivator_all2`='0',`fooder`='0',`flowerbed`='0',`harvester`='0',`hydropinics_time`='0',`hydropinics_type`='0',`irregate`='0',`scarecrow_time`='0',`scarecrow_day`='0',`seeder`='0',`soiler`='0',`time_obmen`='0',`time_start`='0',`time_shmel`='0',`time_yastreb`='0',`time_drakon`='0',`sadovod`='0',`vodoley`='0',`agronom`='0',`botanik`='0',`kormer`='0',`pugach`='0',`tdlevel`='0',`sdlevel`='0',`vdlevel`='0',`gdlevel`='0',`bdlevel`='0',`pdlevel`='0',`ppdlevel`='0',`kdlevel`='0',`agdlevel`='0',`pgdlevel`='0',`time_cp`='0',`count_cp`='0',`status`='0',`date_last`='0',`umoney`='0',`goscomp`='0',`goscomp_plant`='0',`goscomp_time`='0',`expdouble`='Mon',`pol`='1',`email`='',`name`='',`city`='',`date`='',`contacts`='',`autologin`='',`time_support`='0',`browser`='',`last_plant2`='0',`harvester2`='0',`last_soil2`='0',`cultivator2`='0',`pkey`='0',`ank_mails`='1',`gorod_brak`='',`conveyor2`='0',`seeder2`='0',`fooder2`='0',`almaz`='0',`status_icon`='0',`on`='',`ona`='',`onyes`='',`onayes`='',`avtor`='',`dostup`='0',`cook_mas`='0',`conveyor3`='0',`seeder3`='0',`catchfish`='0',`last_fish`='0',`last_korm`='0',`time_fp`='0',`dog_time`='0',`id_fish`='0',`sponder`='0',`theme`='0',`inkubator`='0',`iconka`='0',`ikonka`='',`refi`='0',`count_ref`='0',`mslevel`='0',`master`='0',`brak`='',`famil`='',`strana`='',`icq`='',`skype`='',`obo`='',`id_prig`='0',`arena1`='0',`arena2`='0',`arena3`='',`arena4`='',`arena5`='',`arena_win`='',`arena2max`='',`arena2time`='',`gardener`='',`garden_time`='',`vetriak_time`='0',`vetriak_day`='0',`zkl`='0',`ptime`='0',`last_plant_sh`='0',`last_soil_sh`='0',`cultivator_sh`='0',`harvester_sh`='0',`irregate_sh`='0',`seeder_sh`='0',`soiler_sh`='0',`last_plant_f`='0',`last_soil_f`='0',`cultivator_f`='0',`harvester_f`='0',`irregate_f`='0',`seeder_f`='0',`soiler_f`='0',`sh_time`='0',`sv`='0',`verh`='0',`rvy`='0',`rpr`='0',`rna`='0',`ktime`='0',`ruba`='0',`rtime`='0',`ydochka`='Выбрать',`nazhivka`='Выбрать',`prikormka`='Выбрать',`tnpr`='0',`tnna`='0',`double_res`='0',`read_obyv`='',`poluch_podarok`='',`public_mail`='',`mail_not_shit`='',`sh_myfarm_komp`='0',`panel`='0',`polosa`='0',`panelverh`='0',`med`='0',`new_chat`='0',`new_selsovet`='1',`trofim`='',`trofim_time`='',`workman`='',`workman_time`='',`mypet`='',`nick_pet`='',`mypet_time`='',`rating_pet`='',`cherv`='',`drot`='',`puly`='',`pulym`='',`timepodarok`='',`podarok`='',`pod`='',`lab_m`='',`lab_o`='',`lab_t`='',`house`='',`board`='',`brick`='',`nail`='',`voilok`='',`tel`='',`chat_read`='0';
INSERT INTO `kolhoz_user` SET `id`=3,`search_accelerator`='0',`nick`='',`ip`='',`rating`='0',`password`='',`money`='0',`rubies`='0',`euro`='0',`level`='1',`diamond`='0',`color_nick`='',`elysium_open`='0',`almaznaya_time`='0',`plat_rol`='',`plat_rol_time`='0',`euro_bank_lev`='0',`euro_bank_time`='0',`dostig`='0',`tehnika`='0',`time`='0',`last_plant`='0',`last_soil`='0',`conveyor`='0',`cultivator`='0',`cultivator_all2`='0',`fooder`='0',`flowerbed`='0',`harvester`='0',`hydropinics_time`='0',`hydropinics_type`='0',`irregate`='0',`scarecrow_time`='0',`scarecrow_day`='0',`seeder`='0',`soiler`='0',`time_obmen`='0',`time_start`='0',`time_shmel`='0',`time_yastreb`='0',`time_drakon`='0',`sadovod`='0',`vodoley`='0',`agronom`='0',`botanik`='0',`kormer`='0',`pugach`='0',`tdlevel`='0',`sdlevel`='0',`vdlevel`='0',`gdlevel`='0',`bdlevel`='0',`pdlevel`='0',`ppdlevel`='0',`kdlevel`='0',`agdlevel`='0',`pgdlevel`='0',`time_cp`='0',`count_cp`='0',`status`='0',`date_last`='0',`umoney`='0',`goscomp`='0',`goscomp_plant`='0',`goscomp_time`='0',`expdouble`='Mon',`pol`='1',`email`='',`name`='',`city`='',`date`='',`contacts`='',`autologin`='',`time_support`='0',`browser`='',`last_plant2`='0',`harvester2`='0',`last_soil2`='0',`cultivator2`='0',`pkey`='0',`ank_mails`='1',`gorod_brak`='',`conveyor2`='0',`seeder2`='0',`fooder2`='0',`almaz`='0',`status_icon`='0',`on`='',`ona`='',`onyes`='',`onayes`='',`avtor`='',`dostup`='0',`cook_mas`='0',`conveyor3`='0',`seeder3`='0',`catchfish`='0',`last_fish`='0',`last_korm`='0',`time_fp`='0',`dog_time`='0',`id_fish`='0',`sponder`='0',`theme`='0',`inkubator`='0',`iconka`='0',`ikonka`='',`refi`='0',`count_ref`='0',`mslevel`='0',`master`='0',`brak`='',`famil`='',`strana`='',`icq`='',`skype`='',`obo`='',`id_prig`='0',`arena1`='0',`arena2`='0',`arena3`='',`arena4`='',`arena5`='',`arena_win`='',`arena2max`='',`arena2time`='',`gardener`='',`garden_time`='',`vetriak_time`='0',`vetriak_day`='0',`zkl`='0',`ptime`='0',`last_plant_sh`='0',`last_soil_sh`='0',`cultivator_sh`='0',`harvester_sh`='0',`irregate_sh`='0',`seeder_sh`='0',`soiler_sh`='0',`last_plant_f`='0',`last_soil_f`='0',`cultivator_f`='0',`harvester_f`='0',`irregate_f`='0',`seeder_f`='0',`soiler_f`='0',`sh_time`='0',`sv`='0',`verh`='0',`rvy`='0',`rpr`='0',`rna`='0',`ktime`='0',`ruba`='0',`rtime`='0',`ydochka`='Выбрать',`nazhivka`='Выбрать',`prikormka`='Выбрать',`tnpr`='0',`tnna`='0',`double_res`='0',`read_obyv`='',`poluch_podarok`='',`public_mail`='',`mail_not_shit`='',`sh_myfarm_komp`='0',`panel`='0',`polosa`='0',`panelverh`='0',`med`='0',`new_chat`='0',`new_selsovet`='1',`trofim`='',`trofim_time`='',`workman`='',`workman_time`='',`mypet`='',`nick_pet`='',`mypet_time`='',`rating_pet`='',`cherv`='',`drot`='',`puly`='',`pulym`='',`timepodarok`='',`podarok`='',`pod`='',`lab_m`='',`lab_o`='',`lab_t`='',`house`='',`board`='',`brick`='',`nail`='',`voilok`='',`tel`='',`chat_read`='0';
INSERT INTO `kolhoz_user` SET `id`=4,`search_accelerator`='0',`nick`='',`ip`='',`rating`='0',`password`='',`money`='0',`rubies`='0',`euro`='0',`level`='1',`diamond`='0',`color_nick`='',`elysium_open`='0',`almaznaya_time`='0',`plat_rol`='',`plat_rol_time`='0',`euro_bank_lev`='0',`euro_bank_time`='0',`dostig`='0',`tehnika`='0',`time`='0',`last_plant`='0',`last_soil`='0',`conveyor`='0',`cultivator`='0',`cultivator_all2`='0',`fooder`='0',`flowerbed`='0',`harvester`='0',`hydropinics_time`='0',`hydropinics_type`='0',`irregate`='0',`scarecrow_time`='0',`scarecrow_day`='0',`seeder`='0',`soiler`='0',`time_obmen`='0',`time_start`='0',`time_shmel`='0',`time_yastreb`='0',`time_drakon`='0',`sadovod`='0',`vodoley`='0',`agronom`='0',`botanik`='0',`kormer`='0',`pugach`='0',`tdlevel`='0',`sdlevel`='0',`vdlevel`='0',`gdlevel`='0',`bdlevel`='0',`pdlevel`='0',`ppdlevel`='0',`kdlevel`='0',`agdlevel`='0',`pgdlevel`='0',`time_cp`='0',`count_cp`='0',`status`='0',`date_last`='0',`umoney`='0',`goscomp`='0',`goscomp_plant`='0',`goscomp_time`='0',`expdouble`='Mon',`pol`='1',`email`='',`name`='',`city`='',`date`='',`contacts`='',`autologin`='',`time_support`='0',`browser`='',`last_plant2`='0',`harvester2`='0',`last_soil2`='0',`cultivator2`='0',`pkey`='0',`ank_mails`='1',`gorod_brak`='',`conveyor2`='0',`seeder2`='0',`fooder2`='0',`almaz`='0',`status_icon`='0',`on`='',`ona`='',`onyes`='',`onayes`='',`avtor`='',`dostup`='0',`cook_mas`='0',`conveyor3`='0',`seeder3`='0',`catchfish`='0',`last_fish`='0',`last_korm`='0',`time_fp`='0',`dog_time`='0',`id_fish`='0',`sponder`='0',`theme`='0',`inkubator`='0',`iconka`='0',`ikonka`='',`refi`='0',`count_ref`='0',`mslevel`='0',`master`='0',`brak`='',`famil`='',`strana`='',`icq`='',`skype`='',`obo`='',`id_prig`='0',`arena1`='0',`arena2`='0',`arena3`='',`arena4`='',`arena5`='',`arena_win`='',`arena2max`='',`arena2time`='',`gardener`='',`garden_time`='',`vetriak_time`='0',`vetriak_day`='0',`zkl`='0',`ptime`='0',`last_plant_sh`='0',`last_soil_sh`='0',`cultivator_sh`='0',`harvester_sh`='0',`irregate_sh`='0',`seeder_sh`='0',`soiler_sh`='0',`last_plant_f`='0',`last_soil_f`='0',`cultivator_f`='0',`harvester_f`='0',`irregate_f`='0',`seeder_f`='0',`soiler_f`='0',`sh_time`='0',`sv`='0',`verh`='0',`rvy`='0',`rpr`='0',`rna`='0',`ktime`='0',`ruba`='0',`rtime`='0',`ydochka`='Выбрать',`nazhivka`='Выбрать',`prikormka`='Выбрать',`tnpr`='0',`tnna`='0',`double_res`='0',`read_obyv`='',`poluch_podarok`='',`public_mail`='',`mail_not_shit`='',`sh_myfarm_komp`='0',`panel`='0',`polosa`='0',`panelverh`='0',`med`='0',`new_chat`='0',`new_selsovet`='1',`trofim`='',`trofim_time`='',`workman`='',`workman_time`='',`mypet`='',`nick_pet`='',`mypet_time`='',`rating_pet`='',`cherv`='',`drot`='',`puly`='',`pulym`='',`timepodarok`='',`podarok`='',`pod`='',`lab_m`='',`lab_o`='',`lab_t`='',`house`='',`board`='',`brick`='',`nail`='',`voilok`='',`tel`='',`chat_read`='0';
-- Только синтетические игроки. id=1 — админ: legacy admin_mod() проверяет id.
UPDATE kolhoz_user SET nick='t_admin', status='3', dostup='1', level=100, money='1000000000', rubies='100000', email='t_admin@example.test' WHERE id=1;
UPDATE kolhoz_user SET nick='t_novice', status='0', level=1, money='500000', rubies='5000', email='t_novice@example.test' WHERE id=2;
UPDATE kolhoz_user SET nick='t_mid', status='0', level=35, money='10000000', rubies='10000', email='t_mid@example.test', conveyor=1, conveyor2=0, gardener='3', garden_time='2000000000', last_plant=1, last_soil=1, last_plant2=1, last_soil2=1, last_fish=1, last_korm=1 WHERE id=3;
UPDATE kolhoz_user SET nick='t_rich', status='0', level=100, money='1000000000000000000', rubies='1000000000', email='t_rich@example.test', conveyor=12, conveyor2=12, conveyor3=12, cultivator=12, cultivator2=12, fooder=12, fooder2=12, flowerbed=12, harvester=12, harvester2=12, irregate=12, seeder=12, seeder2=12, seeder3=12, soiler=12, cultivator_sh=12, harvester_sh=12, irregate_sh=12, seeder_sh=12, soiler_sh=12, cultivator_f=12, harvester_f=12, irregate_f=12, seeder_f=12, soiler_f=12, sadovod=12, vodoley=12, agronom=12, botanik=12, kormer=12, pugach=12, catchfish=12, sponder=12, inkubator=12, hydropinics_type=500, hydropinics_time=2000000000, scarecrow_time=2000000000, vetriak_time=2000000000, time_shmel=2000000000, time_yastreb=2000000000, time_drakon=2000000000, last_plant=1, last_soil=1, last_plant2=1, last_soil2=1, last_fish=1, last_korm=1 WHERE id=4;
UPDATE kolhoz_user SET password=MD5('test'), expdouble='Mon', house='0', board='0', brick='0', nail='0', voilok='0', gardener=IF(id=3,'3','0'), garden_time=IF(id=3,'2000000000','0'), trofim='0', trofim_time='0', workman='0', workman_time='0', mypet='0', mypet_time='0', rating_pet='0', cherv='0', drot='0', puly='0', pulym='0', timepodarok='0', podarok='0', pod='0', lab_m='0', lab_o='0', lab_t='0', arena3='0', arena4='0', arena5='0', arena_win='0', arena2max='0', arena2time='0';
-- Явное DECIMAL-приведение сохраняет точность рейтинга выше диапазона DOUBLE.
UPDATE kolhoz_user AS u SET rating=(SELECT COALESCE(CAST(SUM(CAST(rating AS DECIMAL(30,0))) AS CHAR),'0') FROM kolhoz_level WHERE CAST(level AS UNSIGNED)<=u.level);
INSERT INTO kolhoz_collective (id,name,level,money,rubies) VALUES (1,'Тестовый колхоз',10,10000000,10000);
INSERT INTO kolhoz_collective_user (id,id_user,id_collective,status) VALUES (1,3,1,'1'),(2,4,1,'7');
-- Активный синтетический госзаказ предотвращает случайную генерацию при входе.
INSERT INTO kolhoz_collective_gos (id,time,id_plant,type,active) VALUES (1,2000000000,1,'rating','1');
INSERT INTO kolhoz_ground (id,id_user,id_plant,cultivator) VALUES (1,2,0,'1'),(2,2,0,'1');
INSERT INTO kolhoz_ground (id,id_user,id_plant,time,time_water,time_soil,soil,cultivator) VALUES (3,3,1,2000000000,2000000000,2000000000,'1','1'),(4,3,0,0,0,0,'0','1'),(5,4,1,2000000000,2000000000,2000000000,'1','1'),(6,4,0,0,0,0,'0','1');
-- Есть созревший доход загонов и деревьев; будущие сроки не зависят от даты запуска.
INSERT INTO kolhoz_petground (id,id_user,id_pet,level,time,last_rf,time_money2) VALUES (1,3,1,1,2000000000,2000000000,14400),(2,3,0,1,0,0,0),(3,3,0,1,0,0,0),(4,3,0,1,0,0,0),(5,4,1,1,2000000000,2000000000,14400),(6,4,0,1,0,0,0),(7,4,0,1,0,0,0),(8,4,0,1,0,0,0);
INSERT INTO kolhoz_treeground (id,id_user,id_pet,level,time,last_rf,time_money2) VALUES (1,3,1,1,2000000000,2000000000,14400),(2,3,0,1,0,0,0),(3,3,0,1,0,0,0),(4,3,0,1,0,0,0),(5,4,1,1,2000000000,2000000000,14400),(6,4,0,1,0,0,0),(7,4,0,1,0,0,0),(8,4,0,1,0,0,0);
INSERT INTO kolhoz_polka2 (id,id_user,id_plant2,time,cultivator2) VALUES (1,3,1,1,'1'),(2,3,0,0,'1'),(3,3,0,0,'1'),(4,3,0,0,'1'),(5,4,1,1,'1'),(6,4,0,0,'1'),(7,4,0,0,'1'),(8,4,0,0,'1');
INSERT INTO kolhoz_pond (id,id_user,id_plant,time,time_water,time_soil,soil,cultivator) VALUES (1,3,1,2000000000,2000000000,2000000000,'1','1'),(2,3,0,0,0,0,'0','1'),(3,4,1,2000000000,2000000000,2000000000,'1','1'),(4,4,0,0,0,0,'0','1');
