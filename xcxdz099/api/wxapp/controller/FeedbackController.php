<?php

namespace api\wxapp\controller;

use app\admin\model\FeedbackModel;

/**
 * 意见反馈
 */
class FeedbackController extends AuthController
{
    /**
     * @OA\Post(
     *     tags={"反馈"},
     *     summary="提交意见反馈",
     *     path="/wxapp/feedback/submit_feedback",
     *     @OA\Parameter(name="phone", in="query", description="手机号", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="content", in="query", description="反馈内容", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="thumb", in="query", description="反馈内容图片", required=false, @OA\Schema(type="string")),
     *     @OA\Response(response="200", description="An example resource"),
     *     @OA\Response(response="default", description="An example resource")
     * )
     */
    public function submit_feedback()
    {
        $this->checkAuth();
        if ($this->request->isPost()) {
            $phone = $this->request->param('phone', '');
            $content = $this->request->param('content', '');
            $thumb = $this->request->param('thumb', []);

            if (empty($phone)) {
                $this->error('请填写手机号');
            }
            if (empty($content)) {
                $this->error('请填写反馈内容');
            }

            $model = new FeedbackModel();
            $res = $model->create([
                'user_id' => $this->user_id,
                'phone'   => $phone,
                'content' => $content,
                'thumb'   => $thumb,
            ]);
            if ($res) {
                $this->success('提交成功');
            } else {
                $this->error('提交失败');
            }
        } else {
            $this->error('非法操作');
        }
    }
}
