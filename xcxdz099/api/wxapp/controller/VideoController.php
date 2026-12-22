<?php

namespace api\wxapp\controller;

use app\admin\enum\AccountLogEnum;
use app\admin\model\ArticleModel;
use app\admin\model\CommonModel;
use app\admin\model\VideoModel;
use app\admin\model\ViewLogModel;

/**
 * 视频展示
 */
class VideoController extends AuthController
{
    /**
     * @OA\Get(
     *     tags={"视频"},
     *     summary="获取视频列表",
     *     path="/wxapp/video/get_video_list",
     *     @OA\Parameter(name="page", in="query", description="page", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="page_size", in="query", description="page_size", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(
     *         name="keyword",
     *         in="query",
     *         description="keyword",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function get_video_list()
    {
        $page_size = $this->request->param('page_size', 10);
        $keyword = $this->request->param('keyword');

        $map = [];
        $map[] = ['status', '=', 1];
        if (!empty($keyword)) $map[] = ['title', 'like', "%$keyword%"];

        $model = new VideoModel();
        $list = $model->field('id,title,image,video,intro,create_time')->where($map)->order('list_order,id desc')->paginate($page_size);

        $this->success('获取成功', $list);
    }

    /**
     * @OA\Get(
     *     tags={"视频"},
     *     summary="视频信息",
     *     path="/wxapp/video/get_video_info",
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
    public function get_video_info()
    {
        $this->checkAuth();
        $id = $this->request->param('id');

        $model = new VideoModel();
        $info = $model->where(['id' => $id])->find();
        if (empty($info)) $this->error('查询失败');

        $info['other_list'] = $model->field('id,title,image,video,intro,create_time')->where(['status' => 1])->where('id', '<>', $id)->order('list_order,id desc')->limit(0, 6)->select();

        $this->success('获取成功', $info);
    }

    /**
     * @OA\Get(
     *     tags={"视频"},
     *     summary="浏览记录",
     *     path="/wxapp/video/update_view_log",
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
     *         name="type",
     *         in="query",
     *         description="1文章 2视频",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="parent_id",
     *         in="query",
     *         description="信息ID",
     *         required=false,
     *         @OA\Schema(
     *             type="string",
     *         )
     *     ),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function update_view_log()
    {
        $this->checkAuth();
        $type = $this->request->param('type');
        $parent_id = $this->request->param('parent_id');

        $map = [];
        $map[] = ['user_id', '=', $this->user_id];
        $map[] = ['type', '=', $type];
        $map[] = ['parent_id', '=', $parent_id];

        $model = new ViewLogModel();
        $is = $model->where($map)->where('update_time', '>', (time() - 30))->find();
        if (!empty($is)) {
            $time = $is['time'] + 5;
            $model->update(['time' => $time], ['id' => $is['id']]);
        } else {
            $time = 5;
            $model->create([
                'time' => $time,
                'user_id' => $this->user_id,
                'type' => $type,
                'parent_id' => $parent_id,
            ]);
        }

        $is_point = $model->where($map)->where('point', '>', 0)->count();
        if ($is_point == 0) {
            if ($type == 1) {
                $infoModel = new ArticleModel();
            } else {
                $infoModel = new VideoModel();
            }
            $info = $infoModel->where(['id' => $parent_id])->field('view_limit,view_point')->find();
            $view_limit = $info['view_limit'] ?? 0;
            $view_point = $info['view_point'] ?? 0;
            if ($view_point > 0 && $time > $view_limit) {
                CommonModel::accountLogAdd($this->user_id, AccountLogEnum::INTEGRAL_INC_VIEW, AccountLogEnum::INC, $view_point);
            }
        }

        $this->success('成功');
    }
}
