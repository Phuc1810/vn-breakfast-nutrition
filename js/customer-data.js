(function (global) {
  'use strict';

  const STORAGE_KEYS = {
    cart: 'fl_cart',
    orders: 'fl_orders',
    userProfile: 'fl_user_profile',
    bookingDraft: 'fl_booking_draft',
  };
  // Business rules
  const COMBO_DISCOUNT_PER_PAIR = 15000;
  // Tỷ lệ cọc 
  const DEPOSIT_RATE = 0.3;
  // > 150000 || guest = 4 thoả đk cọc 0.3
  const DEPOSIT_MIN_TOTAL = 150000;
  const DEPOSIT_MIN_GUESTS = 4;
  // Rush hour
  const PEAK_START = '07:00';
  const PEAK_END = '08:45';
  // Công suất quầy bếp
  const LIMITED_THRESHOLD = 0.75;

  const FOOD_CATEGORIES = new Set(['noodles', 'bread-rice']);

  /**
   * Modifier groups reusable across dishes (ready for backend JSON replacement).
   */
  const NOODLE_MODIFIERS = [
    { id: 'no-scallions', labelVi: 'Không hành / ngò', labelEn: 'No scallions / cilantro', price: 0, prefKey: 'noScallions' },
    { id: 'separate-broth', labelVi: 'Tách nước dùng (mang đi)', labelEn: 'Separate broth (takeaway)', price: 0, prefKey: 'separateBroth' },
    { id: 'add-quay', labelVi: 'Thêm quẩy giòn', labelEn: 'Extra fried dough sticks', price: 5000 },
    { id: 'add-egg', labelVi: 'Thêm trứng chần', labelEn: 'Add poached egg', price: 8000 },
    { id: 'extra-protein', labelVi: 'Thêm thịt / topping', labelEn: 'Extra meat / topping', price: 15000 },
  ];

  const BREAD_RICE_MODIFIERS = [
    { id: 'no-scallions', labelVi: 'Không hành / ngò', labelEn: 'No scallions / cilantro', price: 0, prefKey: 'noScallions' },
    { id: 'no-chili', labelVi: 'Không ớt / không cay', labelEn: 'No chili / non-spicy', price: 0 },
    { id: 'add-egg', labelVi: 'Thêm trứng ốp la', labelEn: 'Add fried egg', price: 8000 },
    { id: 'extra-pate', labelVi: 'Thêm pate / bơ', labelEn: 'Extra pate / butter', price: 7000 },
  ];

  const COFFEE_MODIFIERS = [
    { id: 'less-sweet', labelVi: 'Ít ngọt / ít sữa', labelEn: 'Less sweet / less milk', price: 0, prefKey: 'lessSweet' },
    { id: 'less-ice', labelVi: 'Ít đá', labelEn: 'Less ice', price: 0, prefKey: 'lessIce' },
    { id: 'serve-hot', labelVi: 'Uống nóng', labelEn: 'Serve hot', price: 0 },
    { id: 'extra-shot', labelVi: 'Thêm shot cà phê', labelEn: 'Extra espresso shot', price: 10000 },
  ];

  const LIGHT_DRINK_MODIFIERS = [
    { id: 'less-sweet', labelVi: 'Ít ngọt', labelEn: 'Less sugar', price: 0, prefKey: 'lessSweet' },
    { id: 'less-ice', labelVi: 'Ít đá', labelEn: 'Less ice', price: 0, prefKey: 'lessIce' },
    { id: 'no-ice', labelVi: 'Không đá', labelEn: 'No ice', price: 0 },
  ];

  /**
   * 20 authentic Vietnamese breakfast dishes & drinks matching ./img/* assets.
   * Includes 1 sold_out item (chao_suon) and 2 low-stock items (mi_quang, banh_bao) for 86'd testing.
   */
  const MENU_ITEMS = [
    // --- Noodles & Hot Dishes (6 items) ---
    {
      id: 'pho_bo',
      nameVi: 'Phở Bò Tái Nạm',
      nameEn: 'Traditional Beef Pho',
      category: 'noodles',
      station: 'kitchen',
      price: 55000,
      prepTime: 6,
      stockStatus: 'available',
      dietaryTags: ['signature', 'no-spicy'],
      modifiers: NOODLE_MODIFIERS,
      image: './img/pho_bo.jpg',
      descVi: 'Nước dùng xương bò hầm 12 giờ thơm mùi hồi quế, thịt tái nạm mềm ngọt và bánh phở dai.',
    },
    {
      id: 'bun_bo',
      nameVi: 'Bún Bò Huế',
      nameEn: 'Hue Spicy Beef Noodle Soup',
      category: 'noodles',
      station: 'kitchen',
      price: 60000,
      prepTime: 7,
      stockStatus: 'available',
      dietaryTags: ['signature'],
      modifiers: NOODLE_MODIFIERS,
      image: './img/bun_bo.jpg',
      descVi: 'Nước dùng sả ớt đậm đà chuẩn vị Huế, bắp bò thái lát, chả cua và rau sống tươi giòn.',
    },
    {
      id: 'bun_rieu',
      nameVi: 'Bún Riêu Cua Đồng',
      nameEn: 'Crab Tomato Noodle Soup',
      category: 'noodles',
      station: 'kitchen',
      price: 50000,
      prepTime: 6,
      stockStatus: 'available',
      dietaryTags: ['no-spicy', 'light'],
      modifiers: NOODLE_MODIFIERS,
      image: './img/bun_rieu.jpg',
      descVi: 'Nước dùng cà chua thanh ngọt, riêu cua đồng béo thơm, đậu hũ chiên vàng và rau muống chẻ.',
    },
    {
      id: 'hu_tieu',
      nameVi: 'Hủ Tiếu Nam Vang',
      nameEn: 'Pork & Shrimp Noodle Soup',
      category: 'noodles',
      station: 'kitchen',
      price: 52000,
      prepTime: 6,
      stockStatus: 'available',
      dietaryTags: ['no-spicy', 'light'],
      modifiers: NOODLE_MODIFIERS,
      image: './img/hu_tieu.jpg',
      descVi: 'Nước dùng trong ngọt thanh từ xương ống, thịt bằm, tôm tươi, trứng cút và hẹ thơm.',
    },
    {
      id: 'mi_quang',
      nameVi: 'Mì Quảng Tôm Thịt',
      nameEn: 'Quang-Style Turmeric Noodles',
      category: 'noodles',
      station: 'kitchen',
      price: 55000,
      prepTime: 7,
      stockStatus: 'low',
      dietaryTags: ['no-spicy'],
      modifiers: NOODLE_MODIFIERS,
      image: './img/mi_quang.jpg',
      descVi: 'Sợi mì vàng nghệ dẻo mềm chan nước nhưn đậm vị, tôm thịt, đậu phộng rang và bánh tráng mè.',
    },
    {
      id: 'chao_suon',
      nameVi: 'Cháo Sườn Sụn',
      nameEn: 'Pork Rib Rice Porridge',
      category: 'noodles',
      station: 'kitchen',
      price: 40000,
      prepTime: 4,
      stockStatus: 'sold_out',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: [
        { id: 'no-scallions', labelVi: 'Không hành / ngò', labelEn: 'No scallions / cilantro', price: 0, prefKey: 'noScallions' },
        { id: 'add-quay', labelVi: 'Thêm quẩy giòn', labelEn: 'Extra fried dough sticks', price: 5000 },
        { id: 'add-egg', labelVi: 'Thêm trứng gà ta', labelEn: 'Add egg yolk', price: 7000 },
      ],
      image: './img/chao_suon.png',
      descVi: 'Cháo gạo xay mịn ninh cùng sườn sụn mềm ngọt, rắc tiêu thơm và quẩy giòn nóng hổi.',
    },

    // --- Bread, Sticky Rice & Rice (7 items) ---
    {
      id: 'bo_ne',
      nameVi: 'Bánh Mì Chảo Bò Né',
      nameEn: 'Sizzling Beef & Egg Skillet',
      category: 'bread-rice',
      station: 'kitchen',
      price: 59000,
      prepTime: 8,
      stockStatus: 'available',
      dietaryTags: ['signature', 'no-spicy'],
      modifiers: BREAD_RICE_MODIFIERS,
      image: './img/bo_ne.jpg',
      descVi: 'Bò ướp tiêu đen áp chảo xèo xèo, trứng ốp la lòng đào, pate béo ngậy ăn kèm bánh mì nóng giòn.',
    },
    {
      id: 'banh_mi_thit',
      nameVi: 'Bánh Mì Thịt Nguội',
      nameEn: 'Vietnamese Pork Banh Mi',
      category: 'bread-rice',
      station: 'kitchen',
      price: 35000,
      prepTime: 4,
      stockStatus: 'available',
      dietaryTags: ['quick', 'signature'],
      modifiers: BREAD_RICE_MODIFIERS,
      image: './img/banh_mi_thit.jpg',
      descVi: 'Ổ bánh mì vỏ giòn rụm kẹp chả lụa, thịt nguội, pate gan nhà làm, đồ chua và ngò rí.',
    },
    {
      id: 'banh_mi_trung',
      nameVi: 'Bánh Mì Trứng Ốp La',
      nameEn: 'Crispy Egg Banh Mi',
      category: 'bread-rice',
      station: 'kitchen',
      price: 28000,
      prepTime: 3,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: BREAD_RICE_MODIFIERS,
      image: './img/banh_mi_trung.png',
      descVi: 'Hai trứng ốp la vàng ươm, dưa leo giòn, hành ngò và nước tương tỏi ớt thơm nhẹ.',
    },
    {
      id: 'banh_cuon',
      nameVi: 'Bánh Cuốn Nóng Nhân Thịt',
      nameEn: 'Steamed Rice Rolls',
      category: 'bread-rice',
      station: 'kitchen',
      price: 45000,
      prepTime: 5,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: [
        { id: 'no-scallions', labelVi: 'Không hành phi', labelEn: 'No crispy shallots', price: 0, prefKey: 'noScallions' },
        { id: 'no-chili', labelVi: 'Nước mắm không cay', labelEn: 'Non-spicy dipping sauce', price: 0 },
        { id: 'add-cha', labelVi: 'Thêm chả lụa', labelEn: 'Extra pork sausage', price: 10000 },
      ],
      image: './img/banh_cuon.jpg',
      descVi: 'Lớp bánh tráng mỏng mịn cuốn thịt bằm mộc nhĩ, ăn kèm chả lụa, giá trụng và nước mắm chua ngọt.',
    },
    {
      id: 'xoi_ga',
      nameVi: 'Xôi Gà Xé Phay',
      nameEn: 'Shredded Chicken Sticky Rice',
      category: 'bread-rice',
      station: 'kitchen',
      price: 42000,
      prepTime: 3,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy'],
      modifiers: [
        { id: 'no-scallions', labelVi: 'Không hành phi / mỡ hành', labelEn: 'No scallion oil / shallots', price: 0, prefKey: 'noScallions' },
        { id: 'add-egg', labelVi: 'Thêm trứng cút kho', labelEn: 'Add braised quail eggs', price: 8000 },
        { id: 'extra-chicken', labelVi: 'Thêm gà xé', labelEn: 'Extra shredded chicken', price: 12000 },
      ],
      image: './img/xoi_ga.png',
      descVi: 'Xôi nếp dẻo thơm rưới mỡ hành, gà ta xé phay đậm vị, chà bông và hành phi vàng giòn.',
    },
    {
      id: 'com_tam',
      nameVi: 'Cơm Tấm Sườn Bì Chả',
      nameEn: 'Broken Rice w/ Grilled Pork',
      category: 'bread-rice',
      station: 'kitchen',
      price: 58000,
      prepTime: 6,
      stockStatus: 'available',
      dietaryTags: ['no-spicy', 'signature'],
      modifiers: BREAD_RICE_MODIFIERS,
      image: './img/com_tam.jpg',
      descVi: 'Sườn cốt lết nướng than mật ong, bì thính giòn, chả trứng hấp và đồ chua kèm nước mắm kẹo.',
    },
    {
      id: 'banh_bao',
      nameVi: 'Bánh Bao Nhân Thịt Trứng Cút',
      nameEn: 'Steamed Pork & Quail Egg Bun',
      category: 'bread-rice',
      station: 'kitchen',
      price: 25000,
      prepTime: 2,
      stockStatus: 'low',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: [
        { id: 'serve-hot', labelVi: 'Hấp thật nóng', labelEn: 'Extra hot steam', price: 0 },
        { id: 'no-chili', labelVi: 'Không tương ớt', labelEn: 'No chili sauce', price: 0 },
      ],
      image: './img/banh_bao.png',
      descVi: 'Vỏ bánh bông xốp nóng hổi, nhân thịt bằm mộc nhĩ, lạp xưởng và trứng cút thơm béo.',
    },

    // --- Coffee & Drinks (7 items) ---
    {
      id: 'ca_phe_sua',
      nameVi: 'Cà Phê Sữa Đá',
      nameEn: 'Vietnamese Iced Milk Coffee',
      category: 'drinks',
      station: 'barista',
      price: 29000,
      prepTime: 3,
      stockStatus: 'available',
      dietaryTags: ['quick', 'signature'],
      modifiers: COFFEE_MODIFIERS,
      image: './img/ca_phe_sua.jpg',
      descVi: 'Cà phê Robusta pha phin đậm vị hòa quyện sữa đặc béo ngọt và đá viên mát lạnh.',
    },
    {
      id: 'ca_phe_den',
      nameVi: 'Cà Phê Đen Pha Phin',
      nameEn: 'Black Dripped Coffee',
      category: 'drinks',
      station: 'barista',
      price: 24000,
      prepTime: 3,
      stockStatus: 'available',
      dietaryTags: ['quick', 'light'],
      modifiers: COFFEE_MODIFIERS,
      image: './img/ca_phe_den.jpg',
      descVi: 'Cà phê rang mộc nguyên chất chiết xuất chậm bằng phin nhôm truyền thống, thơm nồng tỉnh táo.',
    },
    {
      id: 'bac_xiu',
      nameVi: 'Bạc Xỉu Đá',
      nameEn: 'Sweet Condensed Milk Coffee',
      category: 'drinks',
      station: 'barista',
      price: 32000,
      prepTime: 3,
      stockStatus: 'available',
      dietaryTags: ['quick', 'light'],
      modifiers: COFFEE_MODIFIERS,
      image: './img/bac_xiu.jpg',
      descVi: 'Sữa tươi béo dịu cùng sữa đặc ngọt ngào điểm thêm lớp cà phê phin thơm nhẹ dễ uống.',
    },
    {
      id: 'nuoc_cam',
      nameVi: 'Nước Cam Tươi Vắt',
      nameEn: 'Fresh Orange Juice',
      category: 'drinks',
      station: 'barista',
      price: 35000,
      prepTime: 4,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: LIGHT_DRINK_MODIFIERS,
      image: './img/nuoc_cam.jpg',
      descVi: 'Cam sành tươi vắt nguyên chất 100% giàu vitamin C, tiếp năng lượng cho buổi sáng năng động.',
    },
    {
      id: 'tra_chanh',
      nameVi: 'Trà Chanh Tươi',
      nameEn: 'Fresh Lime Iced Tea',
      category: 'drinks',
      station: 'barista',
      price: 22000,
      prepTime: 2,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: LIGHT_DRINK_MODIFIERS,
      image: './img/tra_chanh.jpg',
      descVi: 'Trà xanh lài thanh mát pha cùng chanh tươi và chút đường phèn giải nhiệt sảng khoái.',
    },
    {
      id: 'sua_dau',
      nameVi: 'Sữa Đậu Nành Nhà Làm',
      nameEn: 'Fresh Soy Milk',
      category: 'drinks',
      station: 'barista',
      price: 20000,
      prepTime: 2,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: [
        { id: 'less-sweet', labelVi: 'Ít đường', labelEn: 'Less sugar', price: 0, prefKey: 'lessSweet' },
        { id: 'serve-hot', labelVi: 'Uống nóng', labelEn: 'Serve warm', price: 0 },
        { id: 'less-ice', labelVi: 'Ít đá', labelEn: 'Less ice', price: 0, prefKey: 'lessIce' },
      ],
      image: './img/sua_dau.png',
      descVi: 'Sữa đậu nành nấu mới mỗi sáng thơm mùi lá dứa dịu nhẹ, dùng nóng hoặc lạnh đều ngon.',
    },
    {
      id: 'tra_da',
      nameVi: 'Trà Đá Truyền Thống',
      nameEn: 'Classic Iced Tea',
      category: 'drinks',
      station: 'barista',
      price: 10000,
      prepTime: 1,
      stockStatus: 'available',
      dietaryTags: ['quick', 'no-spicy', 'light'],
      modifiers: [
        { id: 'less-ice', labelVi: 'Ít đá', labelEn: 'Less ice', price: 0, prefKey: 'lessIce' },
        { id: 'serve-hot', labelVi: 'Trà nóng', labelEn: 'Serve hot', price: 0 },
      ],
      image: './img/tra_da.png',
      descVi: 'Trà xanh ướp hương thoang thoảng không đường, mát lạnh đúng điệu bữa sáng Việt Nam.',
    },
  ];

  /**
   * 18 fifteen-minute time slots from 06:30 to 10:45 with Kitchen & Barista capacity loads.
   * Peak hours: 07:00–08:45 (8 slots). Includes available, limited, and full samples.
   */
  const TIME_SLOTS = [
    { id: '06:30', time: '06:30', label: '06:30 – 06:45', isPeak: false, kitchenLoad: 4, kitchenMax: 20, baristaLoad: 3, baristaMax: 24 },
    { id: '06:45', time: '06:45', label: '06:45 – 07:00', isPeak: false, kitchenLoad: 8, kitchenMax: 20, baristaLoad: 7, baristaMax: 24 },
    { id: '07:00', time: '07:00', label: '07:00 – 07:15', isPeak: true, kitchenLoad: 16, kitchenMax: 20, baristaLoad: 14, baristaMax: 24 },
    { id: '07:15', time: '07:15', label: '07:15 – 07:30', isPeak: true, kitchenLoad: 20, kitchenMax: 20, baristaLoad: 19, baristaMax: 24 },
    { id: '07:30', time: '07:30', label: '07:30 – 07:45', isPeak: true, kitchenLoad: 18, kitchenMax: 20, baristaLoad: 20, baristaMax: 24 },
    { id: '07:45', time: '07:45', label: '07:45 – 08:00', isPeak: true, kitchenLoad: 20, kitchenMax: 20, baristaLoad: 24, baristaMax: 24 },
    { id: '08:00', time: '08:00', label: '08:00 – 08:15', isPeak: true, kitchenLoad: 17, kitchenMax: 20, baristaLoad: 18, baristaMax: 24 },
    { id: '08:15', time: '08:15', label: '08:15 – 08:30', isPeak: true, kitchenLoad: 15, kitchenMax: 20, baristaLoad: 15, baristaMax: 24 },
    { id: '08:30', time: '08:30', label: '08:30 – 08:45', isPeak: true, kitchenLoad: 12, kitchenMax: 20, baristaLoad: 11, baristaMax: 24 },
    { id: '08:45', time: '08:45', label: '08:45 – 09:00', isPeak: true, kitchenLoad: 10, kitchenMax: 20, baristaLoad: 10, baristaMax: 24 },
    { id: '09:00', time: '09:00', label: '09:00 – 09:15', isPeak: false, kitchenLoad: 7, kitchenMax: 20, baristaLoad: 8, baristaMax: 24 },
    { id: '09:15', time: '09:15', label: '09:15 – 09:30', isPeak: false, kitchenLoad: 6, kitchenMax: 20, baristaLoad: 6, baristaMax: 24 },
    { id: '09:30', time: '09:30', label: '09:30 – 09:45', isPeak: false, kitchenLoad: 5, kitchenMax: 20, baristaLoad: 5, baristaMax: 24 },
    { id: '09:45', time: '09:45', label: '09:45 – 10:00', isPeak: false, kitchenLoad: 4, kitchenMax: 20, baristaLoad: 4, baristaMax: 24 },
    { id: '10:00', time: '10:00', label: '10:00 – 10:15', isPeak: false, kitchenLoad: 3, kitchenMax: 20, baristaLoad: 4, baristaMax: 24 },
    { id: '10:15', time: '10:15', label: '10:15 – 10:30', isPeak: false, kitchenLoad: 3, kitchenMax: 20, baristaLoad: 2, baristaMax: 24 },
    { id: '10:30', time: '10:30', label: '10:30 – 10:45', isPeak: false, kitchenLoad: 2, kitchenMax: 20, baristaLoad: 2, baristaMax: 24 },
    { id: '10:45', time: '10:45', label: '10:45 – 11:00', isPeak: false, kitchenLoad: 1, kitchenMax: 20, baristaLoad: 2, baristaMax: 24 },
  ];

  // --- Safe storage fallback (works in browsers & Node.js tests) ---
  const memoryStorage = {};

  function readStorage(key, fallback) {
    try {
      if (global && global.localStorage) {
        const raw = global.localStorage.getItem(key);
        return raw ? JSON.parse(raw) : fallback;
      }
    } catch (_err) {
      // Fallback to in-memory store when storage is unavailable
    }
    return Object.prototype.hasOwnProperty.call(memoryStorage, key)
      ? JSON.parse(memoryStorage[key])
      : fallback;
  }

  function writeStorage(key, value) {
    const serialized = JSON.stringify(value);
    try {
      if (global && global.localStorage) {
        global.localStorage.setItem(key, serialized);
      }
    } catch (_err) {
      // Fallback to in-memory store when storage is unavailable
    }
    memoryStorage[key] = serialized;
  }

  function removeStorage(key) {
    try {
      if (global && global.localStorage) {
        global.localStorage.removeItem(key);
      }
    } catch (_err) {
      // Ignore storage removal errors
    }
    delete memoryStorage[key];
  }

  // --- Lookup & Slot helpers ---
  function getDishById(id) {
    return MENU_ITEMS.find((item) => item.id === id) || null;
  }

  function getDishesByCategory(category) {
    if (!category || category === 'all') return MENU_ITEMS.slice();
    return MENU_ITEMS.filter((item) => item.category === category);
  }

  function getSlotByTime(timeOrSlot) {
    if (!timeOrSlot) return null;
    if (typeof timeOrSlot === 'object') {
      return timeOrSlot;
    }
    return TIME_SLOTS.find((slot) => slot.time === timeOrSlot || slot.id === timeOrSlot) || null;
  }

  function isPeakTime(timeStr) {
    if (!timeStr || typeof timeStr !== 'string') return false;
    return timeStr >= PEAK_START && timeStr <= PEAK_END;
  }

  function getSlotStatus(slot) {
    if (!slot) return 'full';
    const kitchenRatio = slot.kitchenMax > 0 ? slot.kitchenLoad / slot.kitchenMax : 1;
    const baristaRatio = slot.baristaMax > 0 ? slot.baristaLoad / slot.baristaMax : 1;
    const maxRatio = Math.max(kitchenRatio, baristaRatio);

    if (kitchenRatio >= 1 || baristaRatio >= 1) return 'full';
    if (maxRatio >= LIMITED_THRESHOLD) return 'limited';
    return 'available';
  }

  function getTimeSlotsWithStatus() {
    return TIME_SLOTS.map((slot) => ({
      ...slot,
      status: getSlotStatus(slot),
      kitchenRemaining: Math.max(0, slot.kitchenMax - slot.kitchenLoad),
      baristaRemaining: Math.max(0, slot.baristaMax - slot.baristaLoad),
    }));
  }

  // --- Pricing & Deposit helpers ---
  function formatVND(amount) {
    const value = Math.round(Number(amount) || 0);
    const sign = value < 0 ? '-' : '';
    const formatted = Math.abs(value)
      .toString()
      .replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `${sign}${formatted}đ`;
  }

  function getModifiersPrice(modifiers) {
    if (!Array.isArray(modifiers)) return 0;
    return modifiers.reduce((sum, mod) => sum + (Number(mod && mod.price) || 0), 0);
  }

  function calculateCartSummary(cartItems) {
    const items = Array.isArray(cartItems) ? cartItems : [];
    let itemCount = 0;
    let foodQty = 0;
    let drinkQty = 0;
    let subtotal = 0;
    let maxPrepTime = 0;

    items.forEach((entry) => {
      const qty = Math.max(0, Number(entry.quantity) || 0);
      if (qty === 0) return;

      const dish = getDishById(entry.dishId || entry.id);
      const category = entry.category || (dish ? dish.category : '');
      const basePrice = Number(entry.price != null ? entry.price : dish ? dish.price : 0);
      const prepTime = Number(entry.prepTime != null ? entry.prepTime : dish ? dish.prepTime : 0);
      const modPrice = getModifiersPrice(entry.modifiers);

      itemCount += qty;
      subtotal += (basePrice + modPrice) * qty;
      if (prepTime > maxPrepTime) maxPrepTime = prepTime;

      if (FOOD_CATEGORIES.has(category)) {
        foodQty += qty;
      } else if (category === 'drinks') {
        drinkQty += qty;
      }
    });

    const comboPairs = Math.min(foodQty, drinkQty);
    const comboDiscount = comboPairs * COMBO_DISCOUNT_PER_PAIR;
    const total = Math.max(0, subtotal - comboDiscount);

    return {
      itemCount,
      foodQty,
      drinkQty,
      subtotal,
      comboPairs,
      comboDiscount,
      total,
      maxPrepTime,
    };
  }

  function getDepositDetails(params) {
    const { slot, total = 0, guests = 1 } = params || {};
    const resolvedSlot = getSlotByTime(slot);
    const numericTotal = Number(total) || 0;
    const numericGuests = Number(guests) || 1;
    const isPeak = resolvedSlot
      ? Boolean(resolvedSlot.isPeak)
      : isPeakTime(typeof slot === 'string' ? slot : '');

    const reasons = [];
    if (isPeak) reasons.push('Khung giờ siêu cao điểm (07:00–08:45)');
    if (numericTotal >= DEPOSIT_MIN_TOTAL) reasons.push('Tổng đơn từ 150.000đ trở lên');
    if (numericGuests >= DEPOSIT_MIN_GUESTS) reasons.push('Nhóm từ 4 khách trở lên');

    const required = reasons.length > 0;
    const depositAmount = required ? Math.round((numericTotal * DEPOSIT_RATE) / 1000) * 1000 : 0;

    return {
      required,
      reasons,
      depositRate: required ? DEPOSIT_RATE : 0,
      depositAmount,
      balanceAmount: Math.max(0, numericTotal - depositAmount),
    };
  }

  function checkDepositRequired(params) {
    return getDepositDetails(params).required;
  }

  // --- Cart Store + Event Broadcast ---
  function emitCartUpdated(cart) {
    const summary = calculateCartSummary(cart);
    try {
      if (global && typeof global.dispatchEvent === 'function' && typeof global.CustomEvent === 'function') {
        global.dispatchEvent(new global.CustomEvent('fl:cart-updated', { detail: { cart, summary } }));
      }
    } catch (_err) {
      // Ignore event dispatch errors in headless environments
    }
    return summary;
  }

  function getCart() {
    const data = readStorage(STORAGE_KEYS.cart, []);
    return Array.isArray(data) ? data : [];
  }

  function saveCart(cart) {
    const normalized = Array.isArray(cart) ? cart : [];
    writeStorage(STORAGE_KEYS.cart, normalized);
    emitCartUpdated(normalized);
    return normalized;
  }

  function buildCartItemKey(dishId, modifiers, note) {
    const modIds = Array.isArray(modifiers)
      ? modifiers.map((m) => m.id || m.labelVi).sort().join('|')
      : '';
    const cleanNote = String(note || '').trim().toLowerCase();
    return `${dishId}__${modIds}__${cleanNote}`;
  }

  function addToCart(payload) {
    const dish = getDishById(payload.dishId || payload.id);
    if (!dish || dish.stockStatus === 'sold_out') {
      return { added: false, reason: 'Món đã hết hoặc không tồn tại.' };
    }

    const quantity = Math.max(1, Number(payload.quantity) || 1);
    const modifiers = Array.isArray(payload.modifiers) ? payload.modifiers : [];
    const note = String(payload.note || '').trim();
    const key = buildCartItemKey(dish.id, modifiers, note);

    const cart = getCart();
    const existing = cart.find((item) => item.cartItemId === key);
    if (existing) {
      existing.quantity += quantity;
    } else {
      cart.push({
        cartItemId: key,
        dishId: dish.id,
        nameVi: dish.nameVi,
        nameEn: dish.nameEn,
        category: dish.category,
        station: dish.station,
        price: dish.price,
        prepTime: dish.prepTime,
        image: dish.image,
        modifiers,
        note,
        quantity,
      });
    }

    saveCart(cart);
    return { added: true, cart, summary: calculateCartSummary(cart) };
  }

  function updateCartItemQty(cartItemId, newQty) {
    const cart = getCart();
    const qty = Math.floor(Number(newQty) || 0);
    const nextCart = qty <= 0
      ? cart.filter((item) => item.cartItemId !== cartItemId)
      : cart.map((item) => (item.cartItemId === cartItemId ? { ...item, quantity: qty } : item));
    return saveCart(nextCart);
  }

  function removeFromCart(cartItemId) {
    const nextCart = getCart().filter((item) => item.cartItemId !== cartItemId);
    return saveCart(nextCart);
  }

  function clearCart() {
    return saveCart([]);
  }

  // --- Orders Store ---
  function generateOrderCode() {
    const year = new Date().getFullYear();
    const randomNum = Math.floor(1000 + Math.random() * 9000);
    return `FL-${year}-${randomNum}`;
  }

  function getOrders() {
    const data = readStorage(STORAGE_KEYS.orders, []);
    return Array.isArray(data) ? data : [];
  }

  function saveOrders(orders) {
    const normalized = Array.isArray(orders) ? orders : [];
    writeStorage(STORAGE_KEYS.orders, normalized);
    return normalized;
  }

  function createOrder(orderData) {
    const orders = getOrders();
    const code = orderData.code || generateOrderCode();
    const nowIso = new Date().toISOString();
    const items = Array.isArray(orderData.items) ? orderData.items : [];
    const hasKitchen = items.some((i) => i.station === 'kitchen');
    const hasBarista = items.some((i) => i.station === 'barista');

    const newOrder = {
      code,
      createdAt: nowIso,
      orderType: orderData.orderType || 'dine-in',
      guests: Number(orderData.guests) || 1,
      seatingArea: orderData.seatingArea || 'Trong nhà',
      slotTime: orderData.slotTime || '09:00',
      slotLabel: orderData.slotLabel || `${orderData.slotTime || '09:00'}`,
      customerName: orderData.customerName || 'Khách hàng',
      customerPhone: orderData.customerPhone || '',
      tableNote: orderData.tableNote || '',
      items,
      summary: orderData.summary || calculateCartSummary(items),
      deposit: orderData.deposit || { required: false, depositAmount: 0, balanceAmount: 0, reasons: [] },
      paymentStatus: orderData.paymentStatus || (orderData.deposit && orderData.deposit.required ? 'deposit_paid' : 'pay_at_store'),
      status: 'confirmed',
      kitchenStatus: hasKitchen ? 'received' : 'completed',
      baristaStatus: hasBarista ? 'received' : 'completed',
      arrivingSoon: false,
      qrToken: `QR-${code}`,
    };

    orders.unshift(newOrder);
    saveOrders(orders);
    return newOrder;
  }

  function getOrderByCode(code) {
    if (!code) return null;
    const target = String(code).trim().toUpperCase();
    return getOrders().find((o) => String(o.code).toUpperCase() === target) || null;
  }

  function updateOrder(code, patch) {
    const orders = getOrders();
    const target = String(code).trim().toUpperCase();
    let updated = null;
    const nextOrders = orders.map((order) => {
      if (String(order.code).toUpperCase() === target) {
        updated = { ...order, ...patch };
        return updated;
      }
      return order;
    });
    saveOrders(nextOrders);
    return updated;
  }

  function createDemoOrder() {
    const existing = getOrderByCode('FL-2026-DEMO');
    if (existing) return existing;
    const pho = getDishById('pho_bo');
    const coffee = getDishById('ca_phe_sua');
    const items = [
      {
        cartItemId: 'demo-pho',
        dishId: pho.id,
        nameVi: pho.nameVi,
        nameEn: pho.nameEn,
        category: pho.category,
        station: pho.station,
        price: pho.price,
        prepTime: pho.prepTime,
        image: pho.image,
        modifiers: [{ id: 'no-scallions', labelVi: 'Không hành / ngò', labelEn: 'No scallions / cilantro', price: 0 }],
        note: 'Ít bánh phở',
        quantity: 1,
      },
      {
        cartItemId: 'demo-coffee',
        dishId: coffee.id,
        nameVi: coffee.nameVi,
        nameEn: coffee.nameEn,
        category: coffee.category,
        station: coffee.station,
        price: coffee.price,
        prepTime: coffee.prepTime,
        image: coffee.image,
        modifiers: [{ id: 'less-sweet', labelVi: 'Ít ngọt / ít sữa', labelEn: 'Less sweet / less milk', price: 0 }],
        note: '',
        quantity: 1,
      },
    ];
    const summary = calculateCartSummary(items);
    const deposit = getDepositDetails({ slot: '07:30', total: summary.total, guests: 2 });
    return createOrder({
      code: 'FL-2026-DEMO',
      orderType: 'dine-in',
      guests: 2,
      seatingArea: 'Trong nhà',
      slotTime: '07:30',
      slotLabel: '07:30 – 07:45',
      customerName: 'Nguyễn Minh An',
      customerPhone: '0901 234 567',
      items,
      summary,
      deposit,
      paymentStatus: 'deposit_paid',
    });
  }

  // --- User Profile & Saved Preferences Store ---
  const DEFAULT_PREFERENCES = {
    noScallions: false,
    separateBroth: false,
    lessSweet: false,
    lessIce: false,
  };

  function getUserProfile() {
    const profile = readStorage(STORAGE_KEYS.userProfile, null);
    if (!profile) return null;
    return {
      ...profile,
      defaultPreferences: {
        ...DEFAULT_PREFERENCES,
        ...(profile.defaultPreferences || {}),
      },
    };
  }

  function saveUserProfile(profile) {
    const normalized = {
      name: String(profile.name || '').trim(),
      phone: String(profile.phone || '').trim(),
      email: String(profile.email || '').trim(),
      loggedIn: profile.loggedIn !== false,
      defaultPreferences: {
        ...DEFAULT_PREFERENCES,
        ...(profile.defaultPreferences || {}),
      },
    };
    writeStorage(STORAGE_KEYS.userProfile, normalized);
    return normalized;
  }

  function logoutUser() {
    removeStorage(STORAGE_KEYS.userProfile);
  }

  // --- Booking Draft (Hero quick selector → menus.html / checkout.html) ---
  function getBookingDraft() {
    return readStorage(STORAGE_KEYS.bookingDraft, {
      orderType: 'dine-in',
      slotTime: '',
      guests: 2,
    });
  }

  function saveBookingDraft(draft) {
    const merged = { ...getBookingDraft(), ...draft };
    writeStorage(STORAGE_KEYS.bookingDraft, merged);
    return merged;
  }

  // --- Dish Stories (Interactive Story Modal on gallery.html) ---
  const DISH_STORIES = {
    bun_rieu: [
      {
        chapter: '01',
        image: './img/story_bunrieu/1.jpg',
        label: 'Thẻ 01 – Khởi Nguồn Từ Đồng Quê',
        title: 'Hương Đồng Gió Nội Bắc Bộ',
        body: 'Bắt nguồn từ những bữa cơm dân dã sau mùa gặt ở vùng đồng bằng Bắc Bộ, bún riêu cua đồng được làm nên từ chính những sản vật mộc mạc nơi bờ ruộng, ao làng.',
      },
      {
        chapter: '02',
        image: './img/story_bunrieu/2.jpg',
        label: 'Thẻ 02 – Sự Tỉ Mỉ Trong Gian Bếp',
        title: 'Giã Tay Lọc Lấy Nước Cốt',
        body: 'Những con cua đồng chắc thịt được rửa sạch, giã tay nhuyễn bằng cối đá rồi kiên nhẫn lọc lấy nước cốt ngọt thanh. Đun lửa nhỏ vừa đủ để từng mảng gạch cua nổi bồng bềnh, béo bùi tự nhiên.',
      },
      {
        chapter: '03',
        image: './img/story_bunrieu/3.jpg',
        label: 'Thẻ 03 – Sắc Vị Hài Hòa',
        title: 'Đậu Rán Vàng & Giấm Bỗng Thơm Dịu',
        body: 'Nước dùng sóng sánh sắc đỏ của cà chua chưng quyện cùng vị chua thanh của giấm bỗng, chan lên sợi bún trắng ngần, điểm thêm đậu phụ rán vàng ươm và chả lụa dai ngon.',
      },
      {
        chapter: '04',
        image: './img/story_bunrieu/4.jpg',
        label: 'Thẻ 04 – Thưởng Thức Trọn Vẹn',
        title: 'Bản Hòa Ca Ẩm Thực Việt',
        body: 'Thêm một đĩa rau ghém xanh mát, chút mắm tôm dậy mùi và ớt chưng cay nồng. Tất cả hòa quyện tạo nên tô bún riêu ấm nóng, đánh thức ký ức thân thương về gian bếp quê nhà.',
      },
    ],
  };

  function getDishStory(dishId) {
    if (!dishId || !Object.prototype.hasOwnProperty.call(DISH_STORIES, dishId)) {
      return null;
    }
    return DISH_STORIES[dishId];
  }

  const FoodLoverData = {
    STORAGE_KEYS,
    COMBO_DISCOUNT_PER_PAIR,
    DEPOSIT_RATE,
    DEPOSIT_MIN_TOTAL,
    DEPOSIT_MIN_GUESTS,
    MENU_ITEMS,
    DISH_STORIES,
    TIME_SLOTS,
    DEFAULT_PREFERENCES,
    getDishById,
    getDishStory,
    getDishesByCategory,
    getSlotByTime,
    isPeakTime,
    getSlotStatus,
    getTimeSlotsWithStatus,
    formatVND,
    getModifiersPrice,
    calculateCartSummary,
    getDepositDetails,
    checkDepositRequired,
    getCart,
    saveCart,
    addToCart,
    updateCartItemQty,
    removeFromCart,
    clearCart,
    generateOrderCode,
    getOrders,
    saveOrders,
    createOrder,
    getOrderByCode,
    updateOrder,
    createDemoOrder,
    getUserProfile,
    saveUserProfile,
    logoutUser,
    getBookingDraft,
    saveBookingDraft,
  };

  if (global) {
    global.FoodLoverData = FoodLoverData;
  }
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = FoodLoverData;
  }
})(typeof window !== 'undefined' ? window : globalThis);
