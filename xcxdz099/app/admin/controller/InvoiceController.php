<?php


namespace app\admin\controller;

use app\admin\model\InvoiceModel;
use cmf\controller\AdminBaseController;

class InvoiceController extends AdminBaseController
{
    public function index()
    {
        $keyword = $this->request->param('keyword');
        $type = $this->request->param('type');
        $status = $this->request->param('status');

        $map = [];
        if (!empty($keyword)) $map[] = ['order_num|top_name|id_card|phone|info_phone', 'like', "%$keyword%"];
        if (!empty($type)) $map[] = ['top_type', '=', $type];
        if (!empty($status)) $map[] = ['status', '=', $status];

        $model = new InvoiceModel();
        $list = $model->where($map)->order('id desc')->paginate(50);

        $list->appends($this->request->param());
        $page = $list->render();

        $this->assign('page', $page);
        $this->assign('list', $list);
        return $this->fetch();
    }

    public function update()
    {
        $model = new InvoiceModel();
        if ($this->request->isPost()) {
            $id = $this->request->param('id');
            $invoice_url = $this->request->param('invoice_url');

            $info = $model->where(['id' => $id])->find();
            if (empty($info)) $this->error('不存在');

            $data['invoice_url'] = $invoice_url;
            $data['status'] = 2;

            $res = $model->where(['id' => $id])->update($data);
            if ($res) {
                $this->success('操作成功');
            } else {
                $this->error('操作失败');
            }
        } else {
            $id = $this->request->param('id');
            $this->assign('id', $id);
            $info = $model->where(['id' => $id])->find();
            $this->assign('info', $info);
            return $this->fetch();
        }
    }
}