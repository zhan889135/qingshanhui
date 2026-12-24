<?php

namespace api\wxapp\controller;

use app\admin\model\CartModel;
use app\admin\model\GoodsColModel;
use app\admin\model\GoodsModel;
use app\admin\model\CategoryModel;
use app\admin\model\OrderCommentModel;
use app\admin\model\ShopModel;
use app\admin\model\SkuAttrModel;
use think\Collection;

class GoodsController extends AuthController
{
    /** 统一过滤商品列表、购物车和收藏，保留历史未归类的商品。 */
    private function filterCategory(array &$map, string $field)
    {
        $hiddenIds = CategoryModel::hiddenIds($this->user_info);
        if ($hiddenIds) {
            $map[] = function ($query) use ($field, $hiddenIds) {
                $query->whereNotIn($field, $hiddenIds)->whereNull($field, 'OR');
            };
        }
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="获取商品分类",
     *     path="/wxapp/goods/get_category",
     *     @OA\Parameter(
     *         name="is_home",
     *         in="query",
     *         description="1首页分类",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="parent_id",
     *         in="query",
     *         description="父级分类id取下级",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_category()
    {
        $is_home = $this->request->param('is_home');
        $parent_id = $this->request->param('parent_id', 0);
        $map = [];
        $map[] = ['status', '=', 1];
        $map[] = ['parent_id', '=', $parent_id];
        if ($is_home == 1) $map[] = ['is_home', '=', 1];
        // 访客和普通会员共用公开分类，下级分类继承一级分类的权限。
        $isDistributor = GoodsModel::isDistributor($this->user_info);
        if (!CategoryModel::isVisibleToUser($parent_id, $isDistributor)) {
            $this->success('获取成功', []);
        }
        if (!$isDistributor) {
            $map[] = ['distribution_only', '=', 0];
        }

        $model = new CategoryModel();
        $list = $model->field('id,cate_name,image,parent_id')->where($map)->order('list_order,id desc')->select();

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="获取商品列表",
     *     path="/wxapp/goods/get_goods_list",
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="page",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="page_size",
     *         in="query",
     *         description="page_size",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="关键词",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="p_cate_id",
     *         in="query",
     *         description="一级分类id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="cate_id",
     *         in="query",
     *         description="二级分类id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="is_hot",
     *         in="query",
     *         description="1热门",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(name="sort", in="query", description="排序 空综合 sales销量 new新品 price价格", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="order", in="query", description="排序方向 desc降序 asc升序", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_goods_list()
    {
        $page_size = $this->request->param('page_size', 10);
        $keyword = $this->request->param('keyword');
        $p_cate_id = $this->request->param('p_cate_id');
        $cate_id = $this->request->param('cate_id');
        $is_hot = $this->request->param('is_hot');
        $sort = $this->request->param('sort');
        $order = $this->request->param('order');

        $model = new GoodsModel();
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;

        $map = [];
        $map[] = ['status', '=', 1];
        // 分类浏览、关键字搜索和同类推荐共用此过滤条件。
        $this->filterCategory($map, 'p_cate_id');
        if (!empty($keyword)) $map[] = ['goods_name', 'like', "%$keyword%"];
        if (!empty($p_cate_id)) $map[] = ['p_cate_id', '=', $p_cate_id];
        if (!empty($cate_id)) $map[] = ['cate_id', '=', $cate_id];
        if (!empty($is_hot)) $map[] = ['is_hot', '=', 1];
        if ($is_distribution) {
            $map[] = ['is_distribution', '=', 1];
        } else {
            $map[] = ['is_user', '=', 1];
        }

        $list = $model->getInfo($map, $page_size, 0, 'id,image,thumb,goods_name,sell_count,show_sell_count,is_attribute,price,distribution_price,original_price,point,stock,tags', $this->buildListOrder($sort, $order, $is_distribution), 1, $is_distribution);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="获取商品详情",
     *     path="/wxapp/goods/get_goods_info",
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_goods_info()
    {
        $id = $this->request->param('id');

        $model = new GoodsModel();
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        //分销员查看分销价（字段仍为 price，小程序端无需改动）
        $data = $model->getInfo(['id' => $id], 0, $id, '*', 'id', 1, $is_distribution);
        if (!empty($data) && !CategoryModel::isVisibleToUser($data['p_cate_id'] ?? 0, $is_distribution)) {
            $this->error('商品不存在或无权查看');
        }
        if (!empty($data)) {
            //商家
            $shopModel = new ShopModel();
            $shop_info = $shopModel->field('id,shop_name,logo')->where(['id' => $data['shop_id']])->find();
            $data['shop_info'] = $shop_info;

            //评价
            $orderCommentModel = new OrderCommentModel();
            $comment_list = $orderCommentModel
                ->where(['goods_id' => $id, 'is_show' => 1])
                ->order('id desc')
                ->append(['user_info'])
                ->limit(2)
                ->select();
            $data['comment_list'] = $comment_list;

            $data['comment_count'] = $orderCommentModel->where(['goods_id' => $id, 'is_show' => 1])->count();

            $goodsColModel = new GoodsColModel();
            $data['is_col'] = $goodsColModel->where(['user_id' => $this->user_id, 'goods_id' => $id])->count();
        }
        $this->success('获取成功', $data);
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="获取评价列表",
     *     path="/wxapp/goods/get_comment_list",
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="商品id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_comment_list()
    {
        $page_size = $this->request->param('page_size', 10);
        $goods_id = $this->request->param('goods_id');

        $map = [];
        $map[] = ['is_show', '=', 1];
        $map[] = ['goods_id', '=', $goods_id];

        $model = new OrderCommentModel();
        $list = $model->where($map)->order('id desc')->append(['user_info'])->paginate($page_size);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Post(
     *     tags={"商城"},
     *     summary="加入购物车",
     *     path="/wxapp/goods/add_cart",
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="goods_id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="sku_id",
     *         in="query",
     *         description="有就传",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function add_cart()
    {
        $this->checkAuth();
        $goods_id = $this->request->param('goods_id');
        $sku_id = $this->request->param('sku_id', 0);
        $count = $this->request->param('count', 1);
        $shop_id = $this->request->param('shop_id', 0);

        $model = new CartModel();
        $goodsModel = new GoodsModel();

        $goods_info = $goodsModel->where(['id' => $goods_id])->find();
        if (empty($goods_info)) $this->error('商品信息错误');
        if (!CategoryModel::isVisibleToUser($goods_info['p_cate_id'] ?? 0, GoodsModel::isDistributor($this->user_info))) {
            $this->error('无权将该商品加入购物车');
        }

        $shop_id = !empty($goods_info['shop_id']) ? $goods_info['shop_id'] : $shop_id;

        $map = [];
        $map['goods_id'] = $goods_id;
        $map['sku_id'] = $sku_id;
        $map['user_id'] = $this->user_id;
        $map['shop_id'] = $shop_id;
        $is = $model->where($map)->count();
        if ($is > 0) {
            $res = $model->where($map)->inc('count', $count)->update();
        } else {
            $data = [];
            $data['sku_id'] = $sku_id;
            $data['user_id'] = $this->user_id;
            $data['count'] = $count;
            $data['goods_id'] = $goods_id;
            $data['create_time'] = time();
            $data['shop_id'] = $shop_id;

            if (!empty($sku_id)) {
                //取sku
                $skuAttrModel = new SkuAttrModel();

                $map = [];
                $map[] = ['a.sku_id', '=', $sku_id];
                $map[] = ['a.status', '=', 1];

                $sku_attr_list = $skuAttrModel->alias('a')
                    ->field('b.attr_name,c.attr_value_name')
                    ->join('shop_attr b', 'a.attr_id=b.id')
                    ->join('shop_attr_value c', 'a.attr_value_id=c.id')
                    ->where($map)->select();

                $sku_arr = [];
                $sku_value_arr = [];
                foreach ($sku_attr_list as $value) {
                    $sku_value_arr[] = $value['attr_value_name'];
                    $sku_arr[] = $value['attr_name'] . ':' . $value['attr_value_name'];
                }
                $data['sku_value'] = implode(';', $sku_value_arr);
                $data['sku_name_value'] = implode(';', $sku_arr);
            }

            $res = $model->create($data);
        }
        if ($res) {
            $this->success('加入成功');
        } else {
            $this->error('加入失败');
        }
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="我的购物车",
     *     path="/wxapp/goods/my_shop_cart",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_shop_cart()
    {
        $this->checkAuth();

        $map = [];
        $map[] = ['a.user_id', '=', $this->user_id];
        $map[] = ['b.status', '=', 1];
        $this->filterCategory($map, 'b.p_cate_id');

        $model = new CartModel();
        $list = $model->alias('a')
            ->field('a.*,b.goods_name,b.image,b.price,b.distribution_price,b.stock,b.status,c.price as sku_price,c.distribution_price as sku_distribution_price,c.stock as sku_stock')
            ->join('shop_goods b', 'a.goods_id = b.id')
            ->leftJoin('shop_goods_sku c', 'a.sku_id = c.id')
            ->where($map)
            ->order('a.id desc')
            ->select();

        $list = $this->processCartItems($list, false, GoodsModel::isDistributor($this->user_info) ? 1 : 0);

        $this->success('获取成功', array_values($list));
    }

    /**
     * @OA\Post(
     *     tags={"商城"},
     *     summary="操做购物车",
     *     path="/wxapp/goods/set_cart",
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="token",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="id",
     *         in="query",
     *         description="购物车id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="count",
     *         in="query",
     *         description="数量",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="delete",
     *         in="query",
     *         description="传1 删除",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function set_cart()
    {
        $this->checkAuth();

        $id = $this->request->param('id');
        $delete = $this->request->param('delete');
        $count = $this->request->param('count');

        $model = new CartModel();

        if ($delete == 1 || $count == 0) {
            $model->destroy($id);
            $this->success('删除成功');
        } else {
            $cart = $model->where(['id' => $id])->find();
            if (empty($cart)) $this->error('错误');

            $model->update(['count' => $count], ['id' => $id]);
            $this->success('成功');
        }
    }

    /**
     * @OA\Post(
     *     tags={"商城"},
     *     summary="收藏商品",
     *     path="/wxapp/goods/col_goods",
     *     @OA\Parameter(
     *         name="goods_id",
     *         in="query",
     *         description="goods_id",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function col_goods()
    {
        $this->checkAuth();
        $goods_id = $this->request->param('goods_id');
        if (empty($goods_id)) $this->error('错误');

        $model = new GoodsColModel();
        $is = $model->where(['user_id' => $this->user_id, 'goods_id' => $goods_id])->count();
        if ($is > 0) {
            $model->where(['user_id' => $this->user_id, 'goods_id' => $goods_id])->delete();
            $this->success('取消成功');
        } else {
            $model->create(['user_id' => $this->user_id, 'goods_id' => $goods_id]);
            $this->success('关注成功');
        }
    }

    /**
     * @OA\Get(
     *     tags={"商城"},
     *     summary="我的收藏",
     *     path="/wxapp/goods/my_col",
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function my_col()
    {
        $this->checkAuth();
        $page_size = $this->request->param('page_size', 10);

        $model = new GoodsColModel();
        $is_distribution = GoodsModel::isDistributor($this->user_info) ? 1 : 0;
        $map = [['a.user_id', '=', $this->user_id]];
        $this->filterCategory($map, 'b.p_cate_id');
        $list = $model->alias('a')->field('b.id,b.image,b.goods_name,b.price,b.distribution_price,b.p_cate_id,b.shop_id,b.stock')
            ->join('shop_goods b', 'b.id = a.goods_id')
            ->where($map)
            ->order('a.id desc')
            ->paginate($page_size)->each(function ($item) use ($is_distribution) {
                $item['image'] = cmf_get_asset_url($item['image']);
                //分销员按分销价展示，展示字段仍为 price
                $item['price'] = GoodsModel::resolvePrice($item['price'] ?? 0, $item['distribution_price'] ?? 0, $is_distribution);
                return $item;
            });

        $this->success('获取成功', $list);
    }

    /**
     * 处理购物车商品集合：过滤无效商品 + 格式化图片和价格
     * 被 my_shop_cart() 和 my_more_shop_cart() 共用，消除重复代码
     */
    private function processCartItems(Collection $collection, bool $withTotalPrice = false, int $is_distribution = 0): array
    {
        return $collection->filter(function ($item) {
            $valid = true;
            if (($item['sku_id'] != 0 && $item['sku_stock'] <= 0) || ($item['sku_id'] == 0 && $item['stock'] <= 0)) {
                $valid = false;
            }
            return $valid;
        })->each(function ($item) use ($withTotalPrice, $is_distribution) {
            $item['image'] = cmf_get_asset_url($item['image']);
            if (!empty($item['sku_price'])) {
                $item['price'] = $item['sku_price'];
                $item['stock'] = $item['sku_stock'];
                $item['distribution_price'] = $item['sku_distribution_price'];
            }
            //分销员按分销价展示/结算，展示字段仍为 price
            $item['price'] = GoodsModel::resolvePrice($item['price'] ?? 0, $item['distribution_price'] ?? 0, $is_distribution);
            if ($withTotalPrice) {
                $item['total_price'] = round($item['price'] * $item['count'], 2);
            }
            return $item;
        })->toArray();
    }
}
