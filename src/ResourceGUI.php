<?php
/**
 * 资源分配模块视图层
 * 只负责拼装 HTML，不包含任何业务逻辑与权限判断。
 */
class ResourceGUI {

    /** 资源列表 */
    public function showResourceList($resources) {
        $html = '<table border="1" cellpadding="6" cellspacing="0">';
        $html .= '<tr>'
            . '<th>资源名称</th><th>资源类型</th><th>容量</th><th>分配日期</th>'
            . '<th>使用人</th><th>状态</th><th>用途</th><th>资源编号</th><th>备注</th>'
            . '</tr>';
        if (empty($resources)) {
            $html .= '<tr><td colspan="9">暂无资源数据</td></tr>';
        } else {
            foreach ($resources as $resource) {
                $html .= '<tr>'
                    . '<td>' . htmlspecialchars($resource->resourceName) . '</td>'
                    . '<td>' . htmlspecialchars($resource->resourceType) . '</td>'
                    . '<td>' . htmlspecialchars($resource->resourceCapacity) . '</td>'
                    . '<td>' . htmlspecialchars($resource->allocationDate) . '</td>'
                    . '<td>' . htmlspecialchars($resource->allocatedUser) . '</td>'
                    . '<td>' . htmlspecialchars($resource->resourceStatus) . '</td>'
                    . '<td>' . htmlspecialchars($resource->allocationPurpose) . '</td>'
                    . '<td>' . htmlspecialchars($resource->resourceIdentifier) . '</td>'
                    . '<td>' . htmlspecialchars($resource->allocationRemark) . '</td>'
                    . '</tr>';
            }
        }
        $html .= '</table>';
        return $html;
    }

    /** 新增资源表单 */
    public function showAddResourceForm() {
        $fields = [
            'resourceName'       => '资源名称',
            'resourceType'       => '资源类型',
            'resourceCapacity'   => '资源容量',
            'allocationDate'     => '分配日期',
            'allocatedUser'      => '使用人',
            'resourceStatus'     => '资源状态',
            'allocationPurpose'  => '分配用途',
            'resourceIdentifier' => '资源编号',
            'allocationRemark'   => '备注'
        ];
        $html = '<form method="post" action="?action=addResource">';
        foreach ($fields as $name => $label) {
            $html .= '<label for="' . $name . '">' . $label . '：</label>';
            $html .= '<input type="text" id="' . $name . '" name="' . $name . '"><br>';
        }
        $html .= '<input type="submit" value="新增资源">';
        $html .= '</form>';
        return $html;
    }

    /** 修改资源表单 */
    public function showUpdateResourceForm() {
        $html = '<form method="post" action="?action=updateResource">';
        $html .= '<label for="resourceIdentifier">资源编号（定位修改对象）：</label>';
        $html .= '<input type="text" id="resourceIdentifier" name="resourceIdentifier"><br>';
        $fields = [
            'resourceName'      => '资源名称',
            'resourceType'      => '资源类型',
            'resourceCapacity'  => '资源容量',
            'allocationDate'    => '分配日期',
            'allocatedUser'     => '使用人',
            'resourceStatus'    => '资源状态',
            'allocationPurpose' => '分配用途',
            'allocationRemark'  => '备注'
        ];
        foreach ($fields as $name => $label) {
            $html .= '<label for="' . $name . '">' . $label . '：</label>';
            $html .= '<input type="text" id="' . $name . '" name="' . $name . '"><br>';
        }
        $html .= '<input type="submit" value="保存修改">';
        $html .= '</form>';
        return $html;
    }

    /** 删除 / 移除资源表单 */
    public function showDeleteResourceForm() {
        $html = '<form method="post" action="?action=deleteResource">';
        $html .= '<label for="resourceIdentifier">资源编号：</label>';
        $html .= '<input type="text" id="resourceIdentifier" name="resourceIdentifier"><br>';
        $html .= '<input type="submit" value="删除资源">';
        $html .= '</form>';
        return $html;
    }

    /** 查询条件表单 */
    public function showSearchResourceForm() {
        $html = '<form method="post" action="?action=searchResources">';
        $html .= '<label for="resourceName">资源名称：</label>';
        $html .= '<input type="text" id="resourceName" name="resourceName"><br>';
        $html .= '<label for="resourceType">资源类型：</label>';
        $html .= '<input type="text" id="resourceType" name="resourceType"><br>';
        $html .= '<label for="resourceStatus">资源状态：</label>';
        $html .= '<input type="text" id="resourceStatus" name="resourceStatus"><br>';
        $html .= '<input type="submit" value="查询资源">';
        $html .= '</form>';
        return $html;
    }

    /** 分页表单 */
    public function showPageForm() {
        $html = '<form method="post" action="?action=getResourcesByPage">';
        $html .= '<label for="page">页码：</label>';
        $html .= '<input type="text" id="page" name="page" value="1"><br>';
        $html .= '<label for="pageSize">每页条数：</label>';
        $html .= '<input type="text" id="pageSize" name="pageSize" value="10"><br>';
        $html .= '<input type="submit" value="分页查看">';
        $html .= '</form>';
        return $html;
    }

    /** 导入表单 */
    public function showImportResourceForm() {
        $html = '<form method="post" action="?action=importResources" enctype="multipart/form-data">';
        $html .= '<label for="file">选择 Excel 文件：</label>';
        $html .= '<input type="file" id="file" name="file"><br>';
        $html .= '<input type="submit" value="导入资源">';
        $html .= '</form>';
        return $html;
    }

    /** 导出表单 */
    public function showExportResourceForm() {
        $html = '<form method="post" action="?action=exportResources">';
        $html .= '<input type="submit" value="导出资源">';
        $html .= '</form>';
        return $html;
    }

    /** 资源关联表单 */
    public function showAssociateResourceForm() {
        $html = '<form method="post" action="?action=associateResource">';
        $html .= '<label for="identifier1">资源编号一：</label>';
        $html .= '<input type="text" id="identifier1" name="identifier1"><br>';
        $html .= '<label for="identifier2">资源编号二：</label>';
        $html .= '<input type="text" id="identifier2" name="identifier2"><br>';
        $html .= '<input type="submit" value="建立关联">';
        $html .= '</form>';
        return $html;
    }

    /** 统一的结果提示 */
    public function showMessage(ResourceDTO $dto) {
        $class = $dto->success ? 'success' : 'error';
        return '<div class="' . $class . '">' . htmlspecialchars($dto->message) . '</div>';
    }
}
