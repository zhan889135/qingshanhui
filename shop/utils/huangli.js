// 黄历数据（本地计算，无需三方接口）
// 依赖 utils/lunar.min.js（lunar-javascript v1.7.8，MIT）
const lunarLib = require('./lunar.min.js')
const Solar = lunarLib.Solar

// 二十八星宿全名（库内个别用字与通行写法不一致，这里按通行版本校正）
const XIU_FULL = {
	角: '角木蛟', 亢: '亢金龙', 氐: '氐土貉', 房: '房日兔', 心: '心月狐', 尾: '尾火虎', 箕: '箕水豹',
	斗: '斗木獬', 牛: '牛金牛', 女: '女土蝠', 虚: '虚日鼠', 危: '危月燕', 室: '室火猪', 壁: '壁水貐',
	奎: '奎木狼', 娄: '娄金狗', 胃: '胃土雉', 昴: '昴日鸡', 毕: '毕月乌', 觜: '觜火猴', 参: '参水猿',
	井: '井木犴', 鬼: '鬼金羊', 柳: '柳土獐', 星: '星日马', 张: '张月鹿', 翼: '翼火蛇', 轸: '轸水蚓',
}

// 宜忌古称 -> 现代用语，未收录的保持原样
const YI_JI_MAP = {
	嫁娶: '结婚',
	纳采: '合婚订婚',
	订盟: '订盟',
	立券: '签订合同',
	移徙: '搬家',
	进人口: '收养子女',
	置产: '买房',
	词讼: '诉讼',
	开市: '开业',
	入宅: '乔迁',
	求嗣: '求子',
	祈福: '祈福',
	祭祀: '祭祀',
	解除: '解除',
	沐浴: '沐浴',
	裁衣: '裁衣',
	冠笄: '冠笄',
	安床: '安床',
	修造: '修造',
	动土: '动土',
	破土: '破土',
	安葬: '安葬',
	修坟: '修坟',
	立碑: '立碑',
	谢土: '谢土',
	移柩: '移柩',
	除服: '除服',
	成服: '成服',
	开光: '开光',
	塑绘: '塑绘',
	斋醮: '斋醮',
	出行: '出行',
	赴任: '赴任',
	会亲友: '会亲友',
	纳财: '纳财',
	交易: '交易',
	开仓: '开仓',
	出货财: '出货财',
	经络: '经络',
	酝酿: '酿酒',
	作灶: '修灶',
	造仓: '造仓',
	开渠: '开渠',
	穿井: '打井',
	掘井: '掘井',
	栽种: '栽种',
	牧养: '牧养',
	纳畜: '纳畜',
	捕捉: '捕捉',
	畋猎: '打猎',
	结网: '结网',
	塞穴: '堵塞洞穴',
	补垣: '修补墙垣',
	断蚁: '灭蚁',
	拆卸: '拆卸',
	起基: '奠基',
	竖柱: '竖柱',
	上梁: '上梁',
	盖屋: '盖屋',
	平治道涂: '修整道路',
	整手足甲: '整手足甲',
	理发: '理发',
	扫舍: '打扫房屋',
	求医: '求医',
	治病: '治病',
	安香: '安香',
	出火: '出火',
	词讼: '诉讼',
	破屋坏垣: '拆除房屋',
	造船: '造船',
	牧养: '牧养',
	上册受封: '接受封赏',
	竖柱上梁: '竖柱上梁',
}

// 一周从周一开始，1月1日所在周计为第 1 周
function getWeekOfYear(year, month, day) {
	const target = new Date(year, month - 1, day)
	const start = new Date(year, 0, 1)
	const startOffset = (start.getDay() + 6) % 7
	const dayOfYear = Math.floor((target - start) / 86400000) + 1
	return Math.ceil((dayOfYear + startOffset) / 7)
}

function mapTerms(list) {
	return (list || []).map((t) => YI_JI_MAP[t] || t)
}

/**
 * 获取某一天的黄历数据
 * @param {Number} year 公历年
 * @param {Number} month 公历月（1-12）
 * @param {Number} day 公历日
 */
function getHuangli(year, month, day) {
	const solar = Solar.fromYmd(year, month, day)
	const lunar = solar.getLunar()

	const pad = (n) => (n < 10 ? '0' + n : '' + n)
	const xiuKey = lunar.getXiu()

	return {
		year,
		month,
		day,
		// 2026年11月25日
		solarText: `${year}年${pad(month)}月${pad(day)}日`,
		// 十月十七
		lunarText: `${lunar.getMonthInChinese()}月${lunar.getDayInChinese()}`,
		// 丙午年 己亥月 癸卯日
		ganZhiText: `${lunar.getYearInGanZhi()}年 ${lunar.getMonthInGanZhi()}月 ${lunar.getDayInGanZhi()}日`,
		shengXiao: lunar.getYearShengXiao(),
		weekText: '周' + solar.getWeekInChinese(),
		weekOfYear: getWeekOfYear(year, month, day),
		// 宜 / 忌
		yiList: mapTerms(lunar.getDayYi()),
		jiList: mapTerms(lunar.getDayJi()),
		// 五行（日纳音）
		wuXing: lunar.getDayNaYin(),
		// 冲鸡煞西
		chongSha: `冲${lunar.getDayChongShengXiao()}煞${lunar.getDaySha()}`,
		// 值神
		zhiShen: lunar.getDayTianShen(),
		// 吉神宜趋 / 凶神宜忌
		jiShenList: lunar.getDayJiShen() || [],
		xiongShaList: lunar.getDayXiongSha() || [],
		// 今日胎神
		taiShen: (lunar.getDayPositionTai() || '').replace(/\s/g, ''),
		// 建除十二神
		zhiXing: lunar.getZhiXing() + '日',
		// 二十八星宿
		xiu: (XIU_FULL[xiuKey] || xiuKey) + '宿星',
		// 彭祖百忌
		pengZuGan: lunar.getPengZuGan(),
		pengZuZhi: lunar.getPengZuZhi(),
		// 节气（当天有节气时用于展示）
		jieQi: lunar.getJieQi() || '',
		// 农历年/月/日数字，便于其他场景使用
		lunarYear: lunar.getYear(),
		lunarMonth: lunar.getMonth(),
		lunarDay: lunar.getDay(),
	}
}

module.exports = {
	getHuangli,
	getWeekOfYear,
}
