# シード画像の出典

`database/seeders/images/` にある写真の出典です。`migrate:fresh --seed` を実行すると、seeder がこれらを public ディスクにコピーし、レシピ画像と手順画像に使います。

- すべて [Pexels](https://www.pexels.com/) の写真で、[Pexels License](https://www.pexels.com/license/) に従います。このライセンスでは商用利用ができ、クレジット表記も不要ですが、出典を明確にするために記録しています。
- 写真は長辺1200pxの JPEG に縮小しています。それ以外の加工はしていません。
- レシピ名どおりの写真が見つからなかったものは、見た目が近い料理の写真で代用し、備考に「代用」と書いています。
- テストでは、これらの写真ではなく Factory が作る単色の画像を使います。

| ファイル | 用途 | 撮影者 | 元ページ | 備考 |
| --- | --- | --- | --- | --- |
| `recipes/nikujaga.jpg` | 基本の肉じゃが | Yang Hao | [Pexels](https://www.pexels.com/photo/cooked-food-on-white-ceramic-bowl-10692537/) | 代用（牛肉と野菜の煮込み） |
| `recipes/omurice.jpg` | ふわとろオムライス | Markus Winkler | [Pexels](https://www.pexels.com/photo/meal-on-plate-19902239/) |  |
| `recipes/karaage.jpg` | 鶏むね肉の唐揚げ | Guilherme Simão | [Pexels](https://www.pexels.com/photo/delicious-japanese-karaage-bowl-with-egg-31317036/) |  |
| `recipes/pork-daikon.jpg` | 豚バラ大根の煮物 | Gu Ko | [Pexels](https://www.pexels.com/photo/traditional-asian-dish-with-meat-and-vegetable-37297763/) | 代用（肉と大根の煮物） |
| `recipes/chicken-curry.jpg` | 簡単チキンカレー | Jazheel Inocencio | [Pexels](https://www.pexels.com/photo/soup-with-meat-and-rice-20127885/) | 代用（チキンカツカレー） |
| `recipes/oyakodon.jpg` | 和風だしの親子丼 | Gu Ko | [Pexels](https://www.pexels.com/photo/delicious-japanese-oyakodon-bowl-with-chicken-37297724/) |  |
| `recipes/tomato-tuna-pasta.jpg` | トマトとツナのパスタ | Willians Huerta | [Pexels](https://www.pexels.com/photo/delicious-spaghetti-with-tomato-sauce-on-plate-36430170/) | 代用（トマトソースのスパゲッティ） |
| `recipes/spinach-namul.jpg` | ほうれん草のナムル | makafood | [Pexels](https://www.pexels.com/photo/spinach-appetizer-in-asian-style-8954279/) |  |
| `recipes/salmon-foil.jpg` | 鮭のホイル焼き | Bronze Digitals | [Pexels](https://www.pexels.com/photo/a-salmon-fillet-topped-with-lemon-slices-5722798/) |  |
| `recipes/miso-soup.jpg` | 野菜たっぷり味噌汁 | Caio Pezzo | [Pexels](https://www.pexels.com/photo/traditional-japanese-miso-soup-with-chopsticks-31264150/) |  |
| `recipes/eggplant-nibitashi.jpg` | なすの煮浸し | Gu Ko | [Pexels](https://www.pexels.com/photo/stir-fried-eggplant-with-green-peppers-on-plate-37297752/) | 代用（なすとピーマンの炒め物） |
| `recipes/tofu-hamburg.jpg` | 豆腐ハンバーグ | Christopher Hiew | [Pexels](https://www.pexels.com/photo/japanese-hambagu-with-rice-and-egg-yolk-40725412/) | 代用（ハンバーグ丼） |
| `recipes/chicken-teriyaki.jpg` | 鶏むね肉の照り焼き | Marvin Sacdalan | [Pexels](https://www.pexels.com/photo/chicken-barbeque-topped-with-slices-of-onion-leeks-on-white-ceramic-plate-13065185/) |  |
| `recipes/kinpira-gobo.jpg` | きんぴらごぼう | Gu Ko | [Pexels](https://www.pexels.com/photo/delicious-shredded-carrot-and-egg-side-dish-37332330/) | 代用（細切り人参の炒め物） |
| `recipes/fried-rice.jpg` | 簡単チャーハン | UNDO KIM | [Pexels](https://www.pexels.com/photo/delicious-asian-chicken-fried-rice-dish-34668500/) |  |
| `recipes/buri-daikon.jpg` | ぶり大根 | Gu Ko | [Pexels](https://www.pexels.com/photo/japanese-braised-fish-and-daikon-dish-on-table-37297762/) |  |
| `recipes/minestrone.jpg` | ミネストローネ | Novkov Visuals | [Pexels](https://www.pexels.com/photo/colorful-vegetable-and-meat-soup-in-white-bowl-34636461/) | 代用（トマトベースの野菜スープ） |
| `recipes/pork-shabu-salad.jpg` | 豚しゃぶサラダ | UNDO KIM | [Pexels](https://www.pexels.com/photo/delicious-grilled-pork-with-spicy-dipping-sauce-35063435/) | 代用（薄切り豚肉と野菜） |
| `recipes/atsuage-nimono.jpg` | 厚揚げの煮物 | Gu Ko | [Pexels](https://www.pexels.com/photo/fried-tofu-with-onions-and-soy-sauce-37297726/) | 代用（厚揚げの玉ねぎのせ） |
| `recipes/gyoza.jpg` | 手作り餃子 | Airam Dato-on | [Pexels](https://www.pexels.com/photo/food-on-plate-16388413/) |  |
| `steps/chopping-green-onion.jpg` | 手順（ねぎを刻む） | Annushka Ahuja | [Pexels](https://www.pexels.com/photo/female-hand-cutting-vegetables-8054737/) |  |
| `steps/cutting-broccoli.jpg` | 手順（ブロッコリーを切る） | Christina & Peter | [Pexels](https://www.pexels.com/photo/slicing-fresh-broccoli-on-wooden-cutting-board-36895527/) |  |
| `steps/frying-pan.jpg` | 手順（フライパンで調理） | cottonbro studio | [Pexels](https://www.pexels.com/photo/black-frying-pan-3298607/) |  |
| `steps/pan-frying-beans.jpg` | 手順（枝豆を炒める） | cottonbro studio | [Pexels](https://www.pexels.com/photo/green-beans-in-frying-pan-3298694/) |  |
| `steps/stirring-sauce.jpg` | 手順（鍋のソースを混ぜる） | kaboompics | [Pexels](https://www.pexels.com/photo/photo-of-a-black-spoon-in-a-pot-with-tomato-sauce-4871235/) |  |
| `steps/sauteing-mushrooms.jpg` | 手順（きのこと玉ねぎを炒める） | Julia Filirovska | [Pexels](https://www.pexels.com/photo/a-person-cooking-using-stove-8250375/) |  |
